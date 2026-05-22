<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClassroomApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_create_classroom()
    {
        $teacher = User::factory()->teacher()->create();
        Sanctum::actingAs($teacher);

        $this->postJson('/api/classrooms', [
            'name' => 'PHP Fundamentals',
            'description' => 'Introductory programming class.',
            'default_ai_level' => 25,
        ])->assertCreated()
            ->assertJsonPath('data.name', 'PHP Fundamentals')
            ->assertJsonPath('data.default_ai_level', 25);
    }

    public function test_student_can_join_classroom_with_invite_code()
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->create();
        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Algorithms',
            'invite_code' => 'ABC12345',
        ]);

        Sanctum::actingAs($student);

        $this->postJson('/api/classrooms/join', [
            'invite_code' => $classroom->invite_code,
        ])->assertOk();

        $this->assertDatabaseHas('classroom_user', [
            'classroom_id' => $classroom->id,
            'student_id' => $student->id,
        ]);
    }

    public function test_student_cannot_view_unjoined_classroom()
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->create();
        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Private Class',
            'invite_code' => 'PRIVATE1',
        ]);

        Sanctum::actingAs($student);

        $this->getJson("/api/classrooms/{$classroom->id}")->assertForbidden();
    }
}
