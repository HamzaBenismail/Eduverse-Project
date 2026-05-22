<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\Classroom;
use App\Models\UploadedFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssessmentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_generate_mixed_assessment_from_uploaded_content()
    {
        Http::fake([
            'http://127.0.0.1:8001/generate-assessment' => Http::response([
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
            ->assertJsonPath('data.status', 'graded')
            ->assertJsonPath('data.total_score', 2.5)
            ->assertJsonCount(2, 'data.answers');

        $this->assertDatabaseHas('assessment_answers', [
            'question_id' => $mcq->id,
            'is_correct' => true,
            'score' => 1,
        ]);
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
}
