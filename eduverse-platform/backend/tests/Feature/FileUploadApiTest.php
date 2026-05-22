<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\UploadedFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile as TestUploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FileUploadApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_upload_supported_file()
    {
        Storage::fake('local');
        $student = User::factory()->create();
        Sanctum::actingAs($student);

        $response = $this->postJson('/api/files', [
            'file' => TestUploadedFile::fake()->create('lesson.pdf', 128, 'application/pdf'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.original_name', 'lesson.pdf')
            ->assertJsonPath('data.status', 'uploaded');

        Storage::disk('local')->assertExists($response->json('data.path'));
    }

    public function test_upload_rejects_unsupported_extension()
    {
        Storage::fake('local');
        $student = User::factory()->create();
        Sanctum::actingAs($student);

        $this->postJson('/api/files', [
            'file' => TestUploadedFile::fake()->create('malware.exe', 128),
        ])->assertStatus(422);
    }

    public function test_teacher_can_download_file_attached_to_their_classroom()
    {
        Storage::fake('local');
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->create();
        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Web Class',
            'invite_code' => 'WEB12345',
        ]);
        $classroom->students()->attach($student->id, ['joined_at' => now()]);

        Storage::disk('local')->put('uploads/test.txt', 'Hello Eduverse');
        $file = UploadedFile::create([
            'user_id' => $student->id,
            'classroom_id' => $classroom->id,
            'original_name' => 'test.txt',
            'stored_name' => 'test.txt',
            'path' => 'uploads/test.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 14,
            'status' => 'uploaded',
        ]);

        Sanctum::actingAs($teacher);

        $this->getJson("/api/files/{$file->id}/download")->assertOk();
    }

    public function test_other_student_cannot_download_private_file()
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();

        Storage::disk('local')->put('uploads/private.txt', 'Private');
        $file = UploadedFile::create([
            'user_id' => $owner->id,
            'original_name' => 'private.txt',
            'stored_name' => 'private.txt',
            'path' => 'uploads/private.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 7,
            'status' => 'uploaded',
        ]);

        Sanctum::actingAs($other);

        $this->getJson("/api/files/{$file->id}/download")->assertForbidden();
    }

    public function test_user_can_extract_text_from_uploaded_file()
    {
        Storage::fake('local');
        Http::fake([
            'http://127.0.0.1:8001/extract-text' => Http::response([
                'text' => 'Introduction to variables in PHP.',
                'metadata' => ['strategy' => 'plain-text', 'characters' => 33],
            ]),
        ]);

        $student = User::factory()->create();
        Sanctum::actingAs($student);

        Storage::disk('local')->put('uploads/lesson.txt', 'Introduction to variables in PHP.');
        $file = UploadedFile::create([
            'user_id' => $student->id,
            'original_name' => 'lesson.txt',
            'stored_name' => 'lesson.txt',
            'path' => 'uploads/lesson.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 33,
            'status' => 'uploaded',
        ]);

        $this->postJson("/api/files/{$file->id}/extract-text")
            ->assertOk()
            ->assertJsonPath('data.status', 'extracted')
            ->assertJsonPath('data.extracted_text', 'Introduction to variables in PHP.');

        Http::assertSent(fn ($request) => $request->url() === 'http://127.0.0.1:8001/extract-text');
    }

    public function test_user_can_generate_notes_from_extracted_text()
    {
        Storage::fake('local');
        Http::fake([
            'http://127.0.0.1:8001/generate-notes' => Http::response([
                'title' => 'lesson.txt',
                'notes_markdown' => '# Variables PHP',
                'metadata' => ['provider' => 'ollama', 'model' => 'llama3.1'],
            ]),
        ]);

        $student = User::factory()->create();
        Sanctum::actingAs($student);

        Storage::disk('local')->put('uploads/lesson.txt', 'Variables are named values.');
        $file = UploadedFile::create([
            'user_id' => $student->id,
            'original_name' => 'lesson.txt',
            'stored_name' => 'lesson.txt',
            'path' => 'uploads/lesson.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 27,
            'status' => 'extracted',
            'extracted_text' => 'Variables are named values.',
        ]);

        $this->postJson("/api/files/{$file->id}/notes")
            ->assertOk()
            ->assertJsonPath('data.status', 'notes_ready')
            ->assertJsonPath('data.notes_markdown', '# Variables PHP');

        $this->getJson("/api/files/{$file->id}/notes")
            ->assertOk()
            ->assertJsonPath('data.title', 'lesson.txt')
            ->assertJsonPath('data.notes_markdown', '# Variables PHP');
    }
}
