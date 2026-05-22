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
        $query = Assessment::with(['classroom', 'teacher', 'sourceFile'])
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
            'source_file_id' => ['required', Rule::exists('uploaded_files', 'id')],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'question_mode' => ['required', Rule::in(['open', 'multiple_choice', 'mixed'])],
            'questions_count' => ['required', 'integer', 'min:1', 'max:20'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:240'],
            'publish' => ['sometimes', 'boolean'],
        ]);

        $classroom = Classroom::findOrFail($data['classroom_id']);
        $this->authorizeClassroomManagement($request, $classroom);

        $sourceFile = UploadedFile::findOrFail($data['source_file_id']);
        $this->authorizeSourceFile($request, $sourceFile, $classroom);

        $sourceText = trim($sourceFile->notes_markdown ?: $sourceFile->extracted_text);
        abort_if($sourceText === '', 422, 'Generate notes or extract text before creating an assessment.');

        try {
            $result = $aiContentService->generateAssessment([
                'title' => $data['title'],
                'source_text' => $sourceText,
                'question_mode' => $data['question_mode'],
                'questions_count' => $data['questions_count'],
                'ai_level' => $classroom->default_ai_level,
            ]);
        } catch (Throwable $exception) {
            return response()->json(['message' => $exception->getMessage()], 502);
        }

        $questions = $this->normalizeGeneratedQuestions($result['questions'] ?? []);
        abort_if(empty($questions), 502, 'The AI service returned no assessment questions.');

        $assessment = Assessment::create([
            'classroom_id' => $classroom->id,
            'teacher_id' => $request->user()->id,
            'source_file_id' => $sourceFile->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'question_mode' => $data['question_mode'],
            'status' => ! empty($data['publish']) ? 'published' : 'draft',
            'duration_minutes' => $data['duration_minutes'] ?? null,
            'ai_metadata' => $result['metadata'] ?? [],
            'published_at' => ! empty($data['publish']) ? now() : null,
        ]);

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

        return response()->json([
            'data' => $assessment->fresh()->load(['classroom', 'teacher', 'sourceFile', 'questions']),
        ], 201);
    }

    public function show(Request $request, Assessment $assessment)
    {
        $this->authorizeAssessmentView($request, $assessment);

        $assessment->load(['classroom', 'teacher', 'sourceFile', 'questions', 'submissions.student']);

        return response()->json(['data' => $assessment]);
    }

    public function publish(Request $request, Assessment $assessment)
    {
        $this->authorizeAssessmentManagement($request, $assessment);

        $assessment->update([
            'status' => 'published',
            'published_at' => $assessment->published_at ?: now(),
        ]);

        return response()->json(['data' => $assessment->fresh()->load(['classroom', 'questions'])]);
    }

    public function submit(Request $request, Assessment $assessment, AiContentService $aiContentService)
    {
        abort_unless($request->user()->isStudent(), 403, 'Only students can submit assessments.');
        abort_unless($assessment->isPublished(), 403, 'This assessment is not published yet.');
        $this->authorizeStudentAssessmentAccess($request, $assessment);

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
                'status' => 'graded',
                'started_at' => now(),
                'submitted_at' => now(),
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

        return response()->json([
            'data' => $assessment->submissions()
                ->with(['student', 'answers.question'])
                ->latest('submitted_at')
                ->get(),
        ]);
    }

    private function normalizeGeneratedQuestions(array $questions): array
    {
        return collect($questions)
            ->map(function ($question) {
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
            })
            ->filter()
            ->values()
            ->all();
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
                'feedback' => $isCorrect ? 'Réponse correcte.' : "Réponse incorrecte. La bonne réponse est {$correct}.",
                'metadata' => ['strategy' => 'exact_option_match'],
            ];
        }

        $studentAnswer = trim((string) ($answerPayload['answer_text'] ?? ''));
        if ($studentAnswer === '') {
            return [
                'score' => 0,
                'is_correct' => false,
                'feedback' => 'Aucune réponse fournie.',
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
                'feedback' => $result['feedback'] ?? 'Réponse corrigée automatiquement.',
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
            'feedback' => 'Correction heuristique utilisée car le service IA était indisponible.',
            'metadata' => [
                'strategy' => 'keyword_overlap_fallback',
                'error' => $exception->getMessage(),
            ],
        ];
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
