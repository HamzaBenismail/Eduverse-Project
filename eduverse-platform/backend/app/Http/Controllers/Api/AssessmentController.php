<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentAnswer;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSubmission;
use App\Models\Classroom;
use App\Models\UploadedFile;
use App\Services\AiContentService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class AssessmentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Assessment::with(['classroom', 'teacher', 'sourceFiles'])
            ->withCount('questions')
            ->latest();

        if ($user->isTeacher()) {
            $query->where('teacher_id', $user->id);
        } elseif ($user->isStudent()) {
            $classroomIds = $user->enrolledClassrooms()->pluck('classrooms.id');
            $query->where('status', 'published')->whereIn('classroom_id', $classroomIds);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request, AiContentService $aiContentService)
    {
        abort_unless($request->user()->isTeacher(), 403, 'Only teachers can generate assessments.');

        $data = $request->validate([
            'classroom_id' => ['required', Rule::exists('classrooms', 'id')],
            'source_file_id' => ['nullable', Rule::exists('uploaded_files', 'id')],
            'source_file_ids' => ['required_without:source_file_id', 'array', 'min:1'],
            'source_file_ids.*' => [Rule::exists('uploaded_files', 'id')],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'question_mode' => ['nullable', Rule::in(['open', 'multiple_choice', 'mixed'])],
            'questions_count' => ['nullable', 'integer', 'min:1', 'max:20'],
            'multiple_choice_count' => ['nullable', 'integer', 'min:0', 'max:20'],
            'open_question_count' => ['nullable', 'integer', 'min:0', 'max:20'],
            'question_order' => ['nullable', Rule::in(['mixed', 'mcq_first', 'open_first', 'as_generated'])],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:240'],
            'publish' => ['sometimes', 'boolean'],
        ]);

        $classroom = Classroom::findOrFail($data['classroom_id']);
        $this->authorizeClassroomManagement($request, $classroom);

        $sourceFiles = $this->resolveSourceFiles($data);
        foreach ($sourceFiles as $sourceFile) {
            $this->authorizeSourceFile($request, $sourceFile, $classroom);
        }

        $plan = $this->resolveQuestionPlan($data);
        $assessmentPayload = [
            'title' => $data['title'],
            'question_mode' => $plan['question_mode'],
            'questions_count' => $plan['total_count'],
            'multiple_choice_count' => $plan['multiple_choice_count'],
            'open_question_count' => $plan['open_question_count'],
            'question_order' => $plan['question_order'],
            'ai_level' => $classroom->default_ai_level,
        ];

        try {
            $result = $aiContentService->generateAssessmentFromFiles($assessmentPayload, $sourceFiles);
        } catch (Throwable $exception) {
            if (! $this->shouldRetryAssessmentWithCachedText($exception)) {
                return response()->json(['message' => $exception->getMessage()], 502);
            }

            try {
                $sourceText = $this->buildSourceText($sourceFiles);
                if ($sourceText === '') {
                    throw new RuntimeException('The selected files could not be read and no extracted text is available.');
                }

                $result = $aiContentService->generateAssessment(array_merge($assessmentPayload, [
                    'source_text' => $sourceText,
                ]));
                $result['metadata'] = array_merge($result['metadata'] ?? [], [
                    'source_mode' => 'cached_text_fallback',
                    'file_generation_error' => $exception->getMessage(),
                ]);
            } catch (Throwable $fallbackException) {
                return response()->json(['message' => $fallbackException->getMessage()], 502);
            }
        }

        $questions = $this->applyQuestionPlan(
            $this->normalizeGeneratedQuestions($result['questions'] ?? []),
            $plan
        );
        abort_if(empty($questions), 502, 'The AI service returned no assessment questions.');
        $aiMetadata = $this->assessmentGenerationMetadata($result['metadata'] ?? [], $questions, $plan);

        $assessment = Assessment::create([
            'classroom_id' => $classroom->id,
            'teacher_id' => $request->user()->id,
            'source_file_id' => $sourceFiles->first()->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'question_mode' => $plan['question_mode'],
            'status' => ! empty($data['publish']) ? 'published' : 'draft',
            'duration_minutes' => $data['duration_minutes'] ?? null,
            'ai_metadata' => $aiMetadata,
            'published_at' => ! empty($data['publish']) ? now() : null,
        ]);

        $assessment->sourceFiles()->sync($sourceFiles->pluck('id')->all());
        $this->syncQuestions($assessment, $questions);

        return response()->json([
            'data' => $this->assessmentForResponse($request, $assessment->fresh(), true),
        ], 201);
    }

    public function show(Request $request, Assessment $assessment)
    {
        $this->authorizeAssessmentView($request, $assessment);

        return response()->json([
            'data' => $this->assessmentForResponse($request, $assessment),
        ]);
    }

    public function update(Request $request, Assessment $assessment)
    {
        $this->authorizeAssessmentManagement($request, $assessment);
        abort_if($assessment->submissions()->exists(), 422, 'This assessment already has submissions and cannot be edited.');

        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:240'],
            'questions' => ['sometimes', 'array', 'min:1'],
            'questions.*.type' => ['required_with:questions', Rule::in(['multiple_choice', 'open'])],
            'questions.*.prompt' => ['required_with:questions', 'string'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.correct_option' => ['nullable', 'string', 'max:20'],
            'questions.*.expected_answer' => ['nullable', 'string'],
            'questions.*.points' => ['required_with:questions', 'numeric', 'min:0.5', 'max:100'],
        ]);

        $assessment->update(Arr::only($data, ['title', 'description', 'duration_minutes']));

        if (array_key_exists('questions', $data)) {
            $questions = $this->normalizeEditableQuestions($data['questions']);
            abort_if(empty($questions), 422, 'At least one valid question is required.');
            $this->syncQuestions($assessment, $questions);
        }

        return response()->json([
            'data' => $this->assessmentForResponse($request, $assessment->fresh(), true),
        ]);
    }

    public function publish(Request $request, Assessment $assessment)
    {
        $this->authorizeAssessmentManagement($request, $assessment);
        abort_unless($assessment->questions()->exists(), 422, 'Add at least one question before publishing.');

        $assessment->update([
            'status' => 'published',
            'published_at' => $assessment->published_at ?: now(),
        ]);

        return response()->json([
            'data' => $this->assessmentForResponse($request, $assessment->fresh(), true),
        ]);
    }

    public function submit(Request $request, Assessment $assessment, AiContentService $aiContentService)
    {
        abort_unless($request->user()->isStudent(), 403, 'Only students can submit assessments.');
        abort_unless($assessment->isPublished(), 403, 'This assessment is not published yet.');
        $this->authorizeStudentAssessmentAccess($request, $assessment);

        $existingSubmission = AssessmentSubmission::where('assessment_id', $assessment->id)
            ->where('student_id', $request->user()->id)
            ->first();
        abort_if($existingSubmission?->isFinal(), 422, 'This assessment has already been finalized by the teacher.');

        $data = $request->validate([
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.question_id' => ['required', Rule::exists('assessment_questions', 'id')],
            'answers.*.answer_text' => ['nullable', 'string'],
            'answers.*.selected_option' => ['nullable', 'string', 'max:20'],
        ]);

        $questions = $assessment->questions()->get()->keyBy('id');
        $answersByQuestion = collect($data['answers'])->keyBy('question_id');

        $submission = AssessmentSubmission::updateOrCreate(
            [
                'assessment_id' => $assessment->id,
                'student_id' => $request->user()->id,
            ],
            [
                'status' => 'temp_graded',
                'grading_status' => 'temp',
                'started_at' => now(),
                'submitted_at' => now(),
                'finalized_at' => null,
                'finalized_by' => null,
                'total_score' => 0,
                'max_score' => $assessment->total_points,
                'feedback' => [],
            ]
        );

        $submission->answers()->delete();

        $totalScore = 0;
        $feedback = [];

        foreach ($questions as $question) {
            $answerPayload = $answersByQuestion->get($question->id, []);
            $graded = $this->gradeQuestion($question, $answerPayload, $aiContentService);
            $totalScore += $graded['score'];
            $feedback[] = [
                'question_id' => $question->id,
                'score' => $graded['score'],
                'max_score' => $question->points,
                'feedback' => $graded['feedback'],
            ];

            AssessmentAnswer::create([
                'submission_id' => $submission->id,
                'question_id' => $question->id,
                'answer_text' => $answerPayload['answer_text'] ?? null,
                'selected_option' => $answerPayload['selected_option'] ?? null,
                'is_correct' => $graded['is_correct'],
                'score' => $graded['score'],
                'max_score' => $question->points,
                'feedback' => $graded['feedback'],
                'grading_metadata' => $graded['metadata'],
                'teacher_adjusted' => false,
            ]);
        }

        $submission->update([
            'total_score' => $totalScore,
            'max_score' => $assessment->total_points,
            'feedback' => $feedback,
        ]);

        return response()->json([
            'data' => $submission->fresh()->load(['assessment.classroom', 'answers.question']),
        ], 201);
    }

    public function submissions(Request $request, Assessment $assessment)
    {
        $this->authorizeAssessmentManagement($request, $assessment);

        $submissions = $assessment->submissions()
            ->with(['student', 'answers.question'])
            ->latest('submitted_at')
            ->get();
        $this->makeSubmissionTeacherVisible($submissions);

        return response()->json(['data' => $submissions]);
    }

    public function reviewSubmission(Request $request, AssessmentSubmission $submission)
    {
        $submission->load(['assessment', 'answers.question']);
        $this->authorizeAssessmentManagement($request, $submission->assessment);

        $data = $request->validate([
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.id' => ['required', Rule::exists('assessment_answers', 'id')],
            'answers.*.score' => ['required', 'numeric', 'min:0'],
            'answers.*.feedback' => ['nullable', 'string'],
        ]);

        $answers = $submission->answers->keyBy('id');
        $totalScore = 0;

        foreach ($data['answers'] as $answerData) {
            $answer = $answers->get($answerData['id']);
            abort_unless($answer, 422, 'Invalid answer for this submission.');

            $score = min((float) $answer->max_score, max(0, (float) $answerData['score']));
            $answer->update([
                'score' => $score,
                'is_correct' => $score >= ((float) $answer->max_score * 0.6),
                'feedback' => $answerData['feedback'] ?? $answer->feedback,
                'teacher_adjusted' => true,
            ]);
            $totalScore += $score;
        }

        $submission->update([
            'status' => 'graded',
            'grading_status' => 'final',
            'total_score' => $totalScore,
            'finalized_at' => now(),
            'finalized_by' => $request->user()->id,
            'feedback' => $submission->answers()->get()->map(fn ($answer) => [
                'question_id' => $answer->question_id,
                'score' => $answer->score,
                'max_score' => $answer->max_score,
                'feedback' => $answer->feedback,
            ])->values()->all(),
        ]);

        $fresh = $submission->fresh()->load(['student', 'assessment', 'answers.question']);
        $this->makeSubmissionTeacherVisible(collect([$fresh]));

        return response()->json(['data' => $fresh]);
    }

    private function assessmentForResponse(Request $request, Assessment $assessment, ?bool $teacherData = null): Assessment
    {
        $assessment->load([
            'classroom',
            'teacher',
            'sourceFile',
            'sourceFiles',
            'questions',
            'submissions.student',
            'submissions.answers.question',
        ]);

        $showTeacherData = $teacherData ?? ($request->user()->isAdmin() || $assessment->teacher_id === $request->user()->id);
        if ($showTeacherData) {
            $assessment->questions->each->makeVisible(['correct_option', 'expected_answer']);
            $this->makeSubmissionTeacherVisible($assessment->submissions);
        }

        return $assessment;
    }

    private function makeSubmissionTeacherVisible($submissions): void
    {
        foreach ($submissions as $submission) {
            foreach ($submission->answers as $answer) {
                $answer->question?->makeVisible(['correct_option', 'expected_answer']);
            }
        }
    }

    private function resolveSourceFiles(array $data)
    {
        $ids = $data['source_file_ids'] ?? [$data['source_file_id']];
        $ids = collect($ids)->filter()->unique()->values();
        abort_if($ids->isEmpty(), 422, 'Select at least one source file.');

        $files = UploadedFile::whereIn('id', $ids)->get();
        abort_if($files->count() !== $ids->count(), 422, 'One or more source files were not found.');

        return $files;
    }

    private function buildSourceText($sourceFiles): string
    {
        return $sourceFiles
            ->map(function (UploadedFile $file) {
                $content = $this->assessmentSourceContent($file);
                if ($content === '') {
                    return null;
                }

                return "## {$file->original_name}\n\n{$content}";
            })
            ->filter()
            ->implode("\n\n---\n\n");
    }

    private function assessmentSourceContent(UploadedFile $file): string
    {
        $extractedText = $this->sanitizeAssessmentSource((string) $file->extracted_text);
        if ($extractedText !== '') {
            return $extractedText;
        }

        return $this->sanitizeAssessmentSource((string) $file->notes_markdown);
    }

    private function sanitizeAssessmentSource(string $content): string
    {
        $content = str_replace(["\r\n", "\r"], "\n", $content);

        $patterns = [
            '/^.*\b(?:Ollama|Eduverse|fallback|assistant IA|service IA|modele IA|modèle IA)\b.*$/mi',
            '/^##\s*Resume\s*$/mi',
            '/^##\s*Points a retenir\s*$/mi',
            '/^##\s*Exercices pratiques proposes\s*$/mi',
        ];

        foreach ($patterns as $pattern) {
            $content = preg_replace($pattern, ' ', $content) ?? $content;
        }

        $content = preg_replace('/[ \t]+/', ' ', $content) ?? $content;
        $content = preg_replace("/\n{3,}/", "\n\n", $content) ?? $content;

        return trim($content);
    }

    private function resolveQuestionPlan(array $data): array
    {
        $mode = $data['question_mode'] ?? null;
        $mcqCount = $data['multiple_choice_count'] ?? null;
        $openCount = $data['open_question_count'] ?? null;

        if ($mcqCount === null && $openCount === null) {
            $total = $data['questions_count'] ?? 6;
            if ($mode === 'multiple_choice') {
                $mcqCount = $total;
                $openCount = 0;
            } elseif ($mode === 'open') {
                $mcqCount = 0;
                $openCount = $total;
            } else {
                $mcqCount = (int) ceil($total / 2);
                $openCount = (int) floor($total / 2);
                $mode = 'mixed';
            }
        }

        $mcqCount = (int) ($mcqCount ?? 0);
        $openCount = (int) ($openCount ?? 0);
        $total = $mcqCount + $openCount;
        abort_if($total < 1 || $total > 20, 422, 'The total number of questions must be between 1 and 20.');

        $mode = $mode ?: ($mcqCount > 0 && $openCount > 0 ? 'mixed' : ($mcqCount > 0 ? 'multiple_choice' : 'open'));
        $order = $data['question_order'] ?? ($mode === 'mixed' ? 'mixed' : ($mcqCount > 0 ? 'mcq_first' : 'open_first'));

        return [
            'question_mode' => $mode,
            'multiple_choice_count' => $mcqCount,
            'open_question_count' => $openCount,
            'total_count' => $total,
            'question_order' => $order,
        ];
    }

    private function normalizeGeneratedQuestions(array $questions): array
    {
        return collect($questions)
            ->map(fn ($question) => $this->normalizeQuestion($question))
            ->filter()
            ->values()
            ->all();
    }

    private function normalizeEditableQuestions(array $questions): array
    {
        return collect($questions)
            ->map(fn ($question) => $this->normalizeQuestion($question))
            ->filter()
            ->values()
            ->all();
    }

    private function normalizeQuestion(array $question): ?array
    {
        $type = Arr::get($question, 'type');
        if (! in_array($type, ['multiple_choice', 'open'], true)) {
            return null;
        }

        $prompt = trim((string) Arr::get($question, 'prompt', ''));
        if ($prompt === '') {
            return null;
        }

        $normalized = [
            'type' => $type,
            'prompt' => $prompt,
            'points' => max(0.5, (float) Arr::get($question, 'points', 1)),
            'metadata' => Arr::get($question, 'metadata', []),
        ];

        if ($type === 'multiple_choice') {
            $options = Arr::get($question, 'options', []);
            $correctOption = strtoupper((string) Arr::get($question, 'correct_option', ''));
            if (! is_array($options) || empty($options) || $correctOption === '') {
                return null;
            }

            $normalized['options'] = $options;
            $normalized['correct_option'] = $correctOption;
        } else {
            $normalized['expected_answer'] = trim((string) Arr::get($question, 'expected_answer', ''));
        }

        return $normalized;
    }

    private function applyQuestionPlan(array $questions, array $plan): array
    {
        $mcq = collect($questions)->where('type', 'multiple_choice')->take($plan['multiple_choice_count'])->values();
        $open = collect($questions)->where('type', 'open')->take($plan['open_question_count'])->values();

        if ($plan['question_order'] === 'open_first') {
            return $open->concat($mcq)->values()->all();
        }

        if ($plan['question_order'] === 'mcq_first') {
            return $mcq->concat($open)->values()->all();
        }

        if ($plan['question_order'] === 'as_generated') {
            return collect($questions)
                ->filter(function ($question) use (&$mcq, &$open) {
                    if ($question['type'] === 'multiple_choice' && $mcq->isNotEmpty()) {
                        $mcq->shift();
                        return true;
                    }

                    if ($question['type'] === 'open' && $open->isNotEmpty()) {
                        $open->shift();
                        return true;
                    }

                    return false;
                })
                ->values()
                ->all();
        }

        $ordered = collect();
        while ($mcq->isNotEmpty() || $open->isNotEmpty()) {
            if ($mcq->isNotEmpty()) {
                $ordered->push($mcq->shift());
            }
            if ($open->isNotEmpty()) {
                $ordered->push($open->shift());
            }
        }

        return $ordered->values()->all();
    }

    private function assessmentGenerationMetadata(array $metadata, array $questions, array $plan): array
    {
        $generatedMcq = collect($questions)->where('type', 'multiple_choice')->count();
        $generatedOpen = collect($questions)->where('type', 'open')->count();
        $generatedTotal = $generatedMcq + $generatedOpen;
        $requestedMcq = (int) $plan['multiple_choice_count'];
        $requestedOpen = (int) $plan['open_question_count'];
        $requestedTotal = (int) $plan['total_count'];

        return array_merge($metadata, [
            'question_plan' => $plan,
            'requested_multiple_choice_count' => $requestedMcq,
            'requested_open_question_count' => $requestedOpen,
            'requested_total_count' => $requestedTotal,
            'accepted_multiple_choice_count' => $generatedMcq,
            'accepted_open_question_count' => $generatedOpen,
            'accepted_total_count' => $generatedTotal,
            'missing_multiple_choice_count' => max(0, $requestedMcq - $generatedMcq),
            'missing_open_question_count' => max(0, $requestedOpen - $generatedOpen),
            'missing_total_count' => max(0, $requestedTotal - $generatedTotal),
            'is_partial' => $generatedTotal < $requestedTotal,
        ]);
    }

    private function syncQuestions(Assessment $assessment, array $questions): void
    {
        $assessment->questions()->delete();
        $totalPoints = 0;

        foreach ($questions as $index => $question) {
            $points = (float) ($question['points'] ?? 1);
            $totalPoints += $points;

            AssessmentQuestion::create([
                'assessment_id' => $assessment->id,
                'type' => $question['type'],
                'prompt' => $question['prompt'],
                'options' => $question['options'] ?? null,
                'correct_option' => $question['correct_option'] ?? null,
                'expected_answer' => $question['expected_answer'] ?? null,
                'points' => $points,
                'order_column' => $index + 1,
                'metadata' => $question['metadata'] ?? [],
            ]);
        }

        $assessment->update(['total_points' => $totalPoints]);
    }

    private function gradeQuestion(AssessmentQuestion $question, array $answerPayload, AiContentService $aiContentService): array
    {
        if ($question->isMultipleChoice()) {
            $selected = strtoupper(trim((string) ($answerPayload['selected_option'] ?? '')));
            $correct = strtoupper(trim((string) $question->correct_option));
            $isCorrect = $selected !== '' && $selected === $correct;

            return [
                'score' => $isCorrect ? (float) $question->points : 0,
                'is_correct' => $isCorrect,
                'feedback' => $isCorrect ? 'Reponse correcte.' : "Reponse incorrecte. La bonne reponse est {$correct}.",
                'metadata' => ['strategy' => 'exact_option_match'],
            ];
        }

        $studentAnswer = trim((string) ($answerPayload['answer_text'] ?? ''));
        if ($studentAnswer === '') {
            return [
                'score' => 0,
                'is_correct' => false,
                'feedback' => 'Aucune reponse fournie.',
                'metadata' => ['strategy' => 'empty_answer'],
            ];
        }

        try {
            $result = $aiContentService->gradeOpenAnswer([
                'question' => $question->prompt,
                'expected_answer' => $question->expected_answer,
                'student_answer' => $studentAnswer,
                'max_points' => $question->points,
            ]);

            $score = min((float) $question->points, max(0, (float) ($result['score'] ?? 0)));

            return [
                'score' => $score,
                'is_correct' => $score >= ((float) $question->points * 0.6),
                'feedback' => $result['feedback'] ?? 'Reponse corrigee automatiquement.',
                'metadata' => $result['metadata'] ?? ['strategy' => 'ai_service'],
            ];
        } catch (Throwable $exception) {
            return $this->fallbackOpenAnswerGrade($question, $studentAnswer, $exception);
        }
    }

    private function fallbackOpenAnswerGrade(AssessmentQuestion $question, string $studentAnswer, Throwable $exception): array
    {
        $expectedWords = collect(preg_split('/\W+/', strtolower((string) $question->expected_answer)))
            ->filter(fn ($word) => strlen($word) >= 4)
            ->unique()
            ->values();

        $studentWords = collect(preg_split('/\W+/', strtolower($studentAnswer)))
            ->filter(fn ($word) => strlen($word) >= 4)
            ->unique();

        $ratio = $expectedWords->isEmpty()
            ? 0.5
            : $expectedWords->intersect($studentWords)->count() / max(1, $expectedWords->count());

        $score = round((float) $question->points * min(1, $ratio), 2);

        return [
            'score' => $score,
            'is_correct' => $score >= ((float) $question->points * 0.6),
            'feedback' => 'Correction heuristique utilisee car le service IA etait indisponible.',
            'metadata' => [
                'strategy' => 'keyword_overlap_fallback',
                'error' => $exception->getMessage(),
            ],
        ];
    }

    private function shouldRetryAssessmentWithCachedText(Throwable $exception): bool
    {
        $message = strtolower($exception->getMessage());

        if (
            str_contains($message, 'quality validation')
            || str_contains($message, 'valid qcm')
            || str_contains($message, 'valid open')
            || str_contains($message, 'course-specific')
        ) {
            return false;
        }

        return str_contains($message, 'extract')
            || str_contains($message, 'could not be read')
            || str_contains($message, 'unsupported file');
    }

    private function authorizeClassroomManagement(Request $request, Classroom $classroom)
    {
        $user = $request->user();

        if ($user->isAdmin() || $classroom->teacher_id === $user->id) {
            return;
        }

        abort(403, 'You cannot manage this classroom.');
    }

    private function authorizeSourceFile(Request $request, UploadedFile $sourceFile, Classroom $classroom)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return;
        }

        if ($sourceFile->classroom_id && $sourceFile->classroom_id !== $classroom->id) {
            abort(403, 'The source file does not belong to this classroom.');
        }

        if ($sourceFile->user_id === $user->id || $classroom->teacher_id === $user->id) {
            return;
        }

        abort(403, 'You cannot use this source file.');
    }

    private function authorizeAssessmentView(Request $request, Assessment $assessment)
    {
        $user = $request->user();

        if ($user->isAdmin() || $assessment->teacher_id === $user->id) {
            return;
        }

        if ($user->isStudent() && $assessment->isPublished()) {
            $this->authorizeStudentAssessmentAccess($request, $assessment);
            return;
        }

        abort(403, 'You cannot access this assessment.');
    }

    private function authorizeAssessmentManagement(Request $request, Assessment $assessment)
    {
        $user = $request->user();

        if ($user->isAdmin() || $assessment->teacher_id === $user->id) {
            return;
        }

        abort(403, 'You cannot manage this assessment.');
    }

    private function authorizeStudentAssessmentAccess(Request $request, Assessment $assessment)
    {
        $isEnrolled = $assessment->classroom
            ->students()
            ->where('users.id', $request->user()->id)
            ->exists();

        abort_unless($isEnrolled, 403, 'You are not enrolled in this assessment classroom.');
    }
}
