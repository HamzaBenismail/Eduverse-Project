<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\Classroom;
use App\Models\UploadedFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssessmentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_generate_mixed_assessment_from_uploaded_content()
    {
        Storage::fake('local');
        Http::fake([
            'http://127.0.0.1:8001/generate-assessment-from-files' => Http::response([
                'title' => 'PHP Basics',
                'questions' => [
                    [
                        'type' => 'multiple_choice',
                        'prompt' => 'Which symbol starts a PHP variable?',
                        'options' => ['A' => '$', 'B' => '#', 'C' => '@', 'D' => '&'],
                        'correct_option' => 'A',
                        'points' => 1,
                    ],
                    [
                        'type' => 'open',
                        'prompt' => 'Explain what a variable is.',
                        'expected_answer' => 'A variable stores a value in memory.',
                        'points' => 2,
                    ],
                ],
                'metadata' => ['provider' => 'ollama'],
            ]),
        ]);
        Storage::disk('local')->put('uploads/php.txt', 'PHP variables store values.');

        $teacher = User::factory()->teacher()->create();
        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'PHP Class',
            'invite_code' => 'PHP12345',
        ]);
        $file = UploadedFile::create([
            'user_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'original_name' => 'php.txt',
            'stored_name' => 'php.txt',
            'path' => 'uploads/php.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 42,
            'status' => 'notes_ready',
            'extracted_text' => 'PHP variables store values.',
            'notes_markdown' => '# PHP variables',
        ]);

        Sanctum::actingAs($teacher);

        $response = $this->postJson('/api/assessments', [
            'classroom_id' => $classroom->id,
            'source_file_id' => $file->id,
            'title' => 'PHP Basics',
            'question_mode' => 'mixed',
            'questions_count' => 2,
            'duration_minutes' => 30,
            'publish' => true,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.total_points', 3)
            ->assertJsonCount(2, 'data.questions');

        $this->assertDatabaseHas('assessment_questions', [
            'prompt' => 'Which symbol starts a PHP variable?',
            'correct_option' => 'A',
        ]);
    }

    public function test_assessment_generation_sends_original_files_to_ai_service()
    {
        Storage::fake('local');
        Http::fake([
            'http://127.0.0.1:8001/generate-assessment-from-files' => Http::response([
                'title' => 'Java Classes',
                'questions' => [
                    [
                        'type' => 'multiple_choice',
                        'prompt' => 'What does a Java class define?',
                        'options' => [
                            'A' => 'A model for objects with attributes and methods',
                            'B' => 'A database connection only',
                            'C' => 'A CSS selector',
                            'D' => 'A package manager command',
                        ],
                        'correct_option' => 'A',
                        'points' => 1,
                    ],
                ],
                'metadata' => ['provider' => 'ollama'],
            ]),
        ]);
        Storage::disk('local')->put(
            'uploads/java.txt',
            'In Java, a class defines objects with attributes, methods, and constructors.'
        );

        $teacher = User::factory()->teacher()->create();
        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Java Class',
            'invite_code' => 'JAVA1234',
        ]);
        $file = UploadedFile::create([
            'user_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'original_name' => 'java.txt',
            'stored_name' => 'java.txt',
            'path' => 'uploads/java.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 100,
            'status' => 'notes_ready',
            'extracted_text' => 'In Java, a class defines objects with attributes, methods, and constructors.',
            'notes_markdown' => 'Le service Ollama est indisponible. Eduverse a produit une note de developpement.',
        ]);

        Sanctum::actingAs($teacher);

        $this->postJson('/api/assessments', [
            'classroom_id' => $classroom->id,
            'source_file_ids' => [$file->id],
            'title' => 'Java Classes',
            'question_mode' => 'multiple_choice',
            'multiple_choice_count' => 1,
            'open_question_count' => 0,
            'duration_minutes' => 30,
        ])->assertCreated();

        Http::assertSent(function ($request) {
            $payload = $request->data();
            $fileContent = base64_decode($payload['files'][0]['content_base64'] ?? '', true);

            return $request->url() === 'http://127.0.0.1:8001/generate-assessment-from-files'
                && ! array_key_exists('source_text', $payload)
                && ($payload['files'][0]['filename'] ?? null) === 'java.txt'
                && str_contains((string) $fileContent, 'In Java, a class defines objects');
        });
    }

    public function test_student_can_submit_assessment_and_receive_automatic_grade()
    {
        Http::fake([
            'http://127.0.0.1:8001/grade-open-answer' => Http::response([
                'score' => 1.5,
                'feedback' => 'Bonne explication, avec un petit manque de précision.',
                'metadata' => ['provider' => 'ollama'],
            ]),
        ]);

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->create();
        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'PHP Class',
            'invite_code' => 'PHP12345',
        ]);
        $classroom->students()->attach($student->id, ['joined_at' => now()]);

        $assessment = Assessment::create([
            'classroom_id' => $classroom->id,
            'teacher_id' => $teacher->id,
            'title' => 'PHP Basics',
            'question_mode' => 'mixed',
            'status' => 'published',
            'total_points' => 3,
            'published_at' => now(),
        ]);
        $mcq = AssessmentQuestion::create([
            'assessment_id' => $assessment->id,
            'type' => 'multiple_choice',
            'prompt' => 'Which symbol starts a PHP variable?',
            'options' => ['A' => '$', 'B' => '#', 'C' => '@', 'D' => '&'],
            'correct_option' => 'A',
            'points' => 1,
            'order_column' => 1,
        ]);
        $open = AssessmentQuestion::create([
            'assessment_id' => $assessment->id,
            'type' => 'open',
            'prompt' => 'Explain what a variable is.',
            'expected_answer' => 'A variable stores a value in memory.',
            'points' => 2,
            'order_column' => 2,
        ]);

        Sanctum::actingAs($student);

        $response = $this->postJson("/api/assessments/{$assessment->id}/submit", [
            'answers' => [
                ['question_id' => $mcq->id, 'selected_option' => 'A'],
                ['question_id' => $open->id, 'answer_text' => 'A variable stores a value.'],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'temp_graded')
            ->assertJsonPath('data.grading_status', 'temp')
            ->assertJsonPath('data.total_score', 2.5)
            ->assertJsonCount(2, 'data.answers');

        $this->assertDatabaseHas('assessment_answers', [
            'question_id' => $mcq->id,
            'is_correct' => true,
            'score' => 1,
        ]);

        $submissionId = $response->json('data.id');
        $answers = collect($response->json('data.answers'))->map(fn ($answer) => [
            'id' => $answer['id'],
            'score' => $answer['question_id'] === $open->id ? 2 : $answer['score'],
            'feedback' => $answer['question_id'] === $open->id
                ? 'Correction enseignant : reponse complete.'
                : $answer['feedback'],
        ])->values()->all();

        Sanctum::actingAs($teacher);

        $this->putJson("/api/assessment-submissions/{$submissionId}/review", [
            'answers' => $answers,
        ])->assertOk()
            ->assertJsonPath('data.grading_status', 'final')
            ->assertJsonPath('data.total_score', 3);
    }

    public function test_student_only_sees_published_assessments_for_joined_classrooms()
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->create();
        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Joined Class',
            'invite_code' => 'JOIN1234',
        ]);
        $otherClassroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Other Class',
            'invite_code' => 'OTHE1234',
        ]);
        $classroom->students()->attach($student->id, ['joined_at' => now()]);

        Assessment::create([
            'classroom_id' => $classroom->id,
            'teacher_id' => $teacher->id,
            'title' => 'Visible assessment',
            'question_mode' => 'open',
            'status' => 'published',
            'published_at' => now(),
        ]);
        Assessment::create([
            'classroom_id' => $otherClassroom->id,
            'teacher_id' => $teacher->id,
            'title' => 'Hidden assessment',
            'question_mode' => 'open',
            'status' => 'published',
            'published_at' => now(),
        ]);

        Sanctum::actingAs($student);

        $this->getJson('/api/assessments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Visible assessment');
    }

    public function test_teacher_can_generate_from_multiple_files_and_edit_questions_before_publish()
    {
        Storage::fake('local');
        Http::fake([
            'http://127.0.0.1:8001/generate-assessment-from-files' => Http::response([
                'title' => 'PHP Basics',
                'questions' => [
                    [
                        'type' => 'multiple_choice',
                        'prompt' => 'Which symbol starts a PHP variable?',
                        'options' => ['A' => '$', 'B' => '#', 'C' => '@', 'D' => '&'],
                        'correct_option' => 'A',
                        'points' => 1,
                    ],
                    [
                        'type' => 'open',
                        'prompt' => 'Explain variable assignment.',
                        'expected_answer' => 'Assignment stores a value in a variable.',
                        'points' => 2,
                    ],
                ],
                'metadata' => ['provider' => 'ollama'],
            ]),
        ]);
        Storage::disk('local')->put('uploads/variables.txt', 'Variables store values.');
        Storage::disk('local')->put('uploads/conditions.txt', 'Conditions control flow.');

        $teacher = User::factory()->teacher()->create();
        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'PHP Class',
            'invite_code' => 'PHP12345',
        ]);
        $firstFile = UploadedFile::create([
            'user_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'original_name' => 'variables.txt',
            'stored_name' => 'variables.txt',
            'path' => 'uploads/variables.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 42,
            'status' => 'notes_ready',
            'extracted_text' => 'Variables store values.',
            'notes_markdown' => '# Variables',
        ]);
        $secondFile = UploadedFile::create([
            'user_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'original_name' => 'conditions.txt',
            'stored_name' => 'conditions.txt',
            'path' => 'uploads/conditions.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 42,
            'status' => 'notes_ready',
            'extracted_text' => 'Conditions control flow.',
            'notes_markdown' => '# Conditions',
        ]);

        Sanctum::actingAs($teacher);

        $response = $this->postJson('/api/assessments', [
            'classroom_id' => $classroom->id,
            'source_file_ids' => [$firstFile->id, $secondFile->id],
            'title' => 'PHP Basics',
            'question_mode' => 'mixed',
            'multiple_choice_count' => 1,
            'open_question_count' => 1,
            'question_order' => 'open_first',
            'duration_minutes' => 30,
            'publish' => false,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.questions.0.type', 'open')
            ->assertJsonCount(2, 'data.source_files');

        $assessmentId = $response->json('data.id');

        $this->putJson("/api/assessments/{$assessmentId}", [
            'title' => 'PHP Basics Edited',
            'questions' => [
                [
                    'type' => 'open',
                    'prompt' => 'Explain conditions.',
                    'expected_answer' => 'Conditions execute code depending on a boolean expression.',
                    'points' => 2,
                ],
                [
                    'type' => 'multiple_choice',
                    'prompt' => 'Which symbol starts a PHP variable?',
                    'options' => ['A' => '$', 'B' => '#', 'C' => '@', 'D' => '&'],
                    'correct_option' => 'A',
                    'points' => 1,
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('data.title', 'PHP Basics Edited')
            ->assertJsonPath('data.questions.0.prompt', 'Explain conditions.')
            ->assertJsonPath('data.total_points', 3);

        $this->postJson("/api/assessments/{$assessmentId}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', 'published');
    }

    public function test_partial_ai_generation_creates_editable_draft_with_metadata()
    {
        Storage::fake('local');
        Http::fake([
            'http://127.0.0.1:8001/generate-assessment-from-files' => Http::response([
                'title' => 'Java POO',
                'questions' => [
                    [
                        'type' => 'multiple_choice',
                        'prompt' => 'Quel mot-cle Java declare une classe ?',
                        'options' => ['A' => 'class', 'B' => 'route', 'C' => 'style', 'D' => 'table'],
                        'correct_option' => 'A',
                        'points' => 1,
                    ],
                ],
                'metadata' => [
                    'provider' => 'ollama',
                    'is_partial' => true,
                    'requested_multiple_choice_count' => 2,
                    'requested_open_question_count' => 1,
                    'accepted_multiple_choice_count' => 1,
                    'accepted_open_question_count' => 0,
                    'missing_multiple_choice_count' => 1,
                    'missing_open_question_count' => 1,
                    'validation_rejection_count' => 4,
                ],
            ]),
        ]);
        Storage::disk('local')->put('uploads/java-poo.txt', 'Une classe Java est declaree avec le mot-cle class.');

        $teacher = User::factory()->teacher()->create();
        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Java POO',
            'invite_code' => 'JAVAPOO1',
        ]);
        $file = UploadedFile::create([
            'user_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'original_name' => 'java-poo.txt',
            'stored_name' => 'java-poo.txt',
            'path' => 'uploads/java-poo.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 65,
            'status' => 'text_extracted',
            'extracted_text' => 'Une classe Java est declaree avec le mot-cle class.',
        ]);

        Sanctum::actingAs($teacher);

        $response = $this->postJson('/api/assessments', [
            'classroom_id' => $classroom->id,
            'source_file_ids' => [$file->id],
            'title' => 'Java POO',
            'question_mode' => 'mixed',
            'multiple_choice_count' => 2,
            'open_question_count' => 1,
            'duration_minutes' => 30,
            'publish' => false,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.ai_metadata.is_partial', true)
            ->assertJsonPath('data.ai_metadata.requested_total_count', 3)
            ->assertJsonPath('data.ai_metadata.accepted_total_count', 1)
            ->assertJsonPath('data.ai_metadata.missing_total_count', 2)
            ->assertJsonCount(1, 'data.questions');

        $this->postJson("/api/assessments/{$response->json('data.id')}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', 'published');
    }

    public function test_zero_question_ai_failure_returns_bad_gateway()
    {
        Storage::fake('local');
        Http::fake([
            'http://127.0.0.1:8001/generate-assessment-from-files' => Http::response([
                'detail' => 'Ollama did not produce any valid course-specific assessment questions.',
            ], 502),
        ]);
        Storage::disk('local')->put('uploads/java.txt', 'Une classe Java est declaree avec le mot-cle class.');

        $teacher = User::factory()->teacher()->create();
        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Java',
            'invite_code' => 'JAVA9999',
        ]);
        $file = UploadedFile::create([
            'user_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'original_name' => 'java.txt',
            'stored_name' => 'java.txt',
            'path' => 'uploads/java.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 65,
            'status' => 'text_extracted',
            'extracted_text' => 'Une classe Java est declaree avec le mot-cle class.',
        ]);

        Sanctum::actingAs($teacher);

        $this->postJson('/api/assessments', [
            'classroom_id' => $classroom->id,
            'source_file_ids' => [$file->id],
            'title' => 'Java',
            'question_mode' => 'multiple_choice',
            'multiple_choice_count' => 1,
            'open_question_count' => 0,
            'duration_minutes' => 30,
        ])->assertStatus(502)
            ->assertJsonPath('message', 'Ollama did not produce any valid course-specific assessment questions.');
    }
}
