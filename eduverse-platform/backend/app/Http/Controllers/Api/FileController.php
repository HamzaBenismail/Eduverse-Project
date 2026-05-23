<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\UploadedFile;
use App\Services\AiContentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class FileController extends Controller
{
    private const MAX_UPLOAD_KB = 20480;
    private const MAX_UPLOAD_MB = 20;
    private const ALLOWED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt',
        'py', 'java', 'js', 'c', 'cpp', 'php', 'html', 'css', 'json', 'md',
    ];

    public function index(Request $request)
    {
        $user = $request->user();

        $query = UploadedFile::with(['user', 'classroom'])->latest();

        if ($user->isTeacher()) {
            $classroomIds = $user->teachingClassrooms()->pluck('id');
            $query->where(function ($builder) use ($user, $classroomIds) {
                $builder->where('user_id', $user->id)
                    ->orWhereIn('classroom_id', $classroomIds);
            });
        } elseif ($user->isStudent()) {
            $query->where('user_id', $user->id);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:'.self::MAX_UPLOAD_KB],
            'classroom_id' => ['nullable', Rule::exists('classrooms', 'id')],
        ], $this->uploadValidationMessages());

        $file = $data['file'];
        $extension = strtolower($file->getClientOriginalExtension());

        abort_unless(in_array($extension, self::ALLOWED_EXTENSIONS, true), 422, 'This file type is not supported.');

        $classroom = null;
        if (! empty($data['classroom_id'])) {
            $classroom = Classroom::findOrFail($data['classroom_id']);
            $this->authorizeClassroomAccess($request, $classroom);
        }

        $storedName = Str::uuid()->toString().'.'.$extension;
        $path = $file->storeAs('uploads', $storedName, 'local');

        $uploadedFile = UploadedFile::create([
            'user_id' => $request->user()->id,
            'classroom_id' => $classroom?->id,
            'original_name' => $file->getClientOriginalName(),
            'stored_name' => $storedName,
            'path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'size_bytes' => $file->getSize(),
            'status' => 'uploaded',
        ]);

        return response()->json(['data' => $uploadedFile->load(['user', 'classroom'])], 201);
    }

    public function show(Request $request, UploadedFile $file)
    {
        $this->authorizeFileAccess($request, $file);

        return response()->json(['data' => $file->load(['user', 'classroom'])]);
    }

    public function download(Request $request, UploadedFile $file)
    {
        $this->authorizeFileAccess($request, $file);

        abort_unless(Storage::disk('local')->exists($file->path), 404, 'File not found on disk.');

        return Storage::disk('local')->download($file->path, $file->original_name);
    }

    public function extractText(Request $request, UploadedFile $file, AiContentService $aiContentService)
    {
        $this->authorizeFileAccess($request, $file);

        abort_unless(Storage::disk('local')->exists($file->path), 404, 'File not found on disk.');

        try {
            $file = $this->runTextExtraction($file, $aiContentService);
        } catch (Throwable $exception) {
            $file->forceFill([
                'status' => 'failed',
                'processing_error' => $exception->getMessage(),
            ])->save();

            return response()->json([
                'message' => $exception->getMessage(),
                'data' => $file->fresh(['user', 'classroom']),
            ], 502);
        }

        return response()->json(['data' => $file]);
    }

    public function generateNotes(Request $request, UploadedFile $file, AiContentService $aiContentService)
    {
        $this->authorizeFileAccess($request, $file);

        abort_unless(Storage::disk('local')->exists($file->path), 404, 'File not found on disk.');

        try {
            if (! $file->extracted_text) {
                $file = $this->runTextExtraction($file, $aiContentService);
            }

            $file->forceFill([
                'status' => 'transforming',
                'processing_error' => null,
            ])->save();

            $aiLevel = $file->classroom?->default_ai_level;
            $result = $aiContentService->generateNotes($file, $aiLevel);
            $notes = trim($result['notes_markdown'] ?? '');

            if ($notes === '') {
                throw new RuntimeException('The AI service returned empty notes.');
            }

            $file->forceFill([
                'status' => 'notes_ready',
                'notes_title' => $result['title'] ?? $file->original_name,
                'notes_markdown' => $notes,
                'notes_metadata' => $result['metadata'] ?? [],
                'notes_generated_at' => now(),
                'processing_error' => null,
            ])->save();
        } catch (Throwable $exception) {
            $file->forceFill([
                'status' => 'failed',
                'processing_error' => $exception->getMessage(),
            ])->save();

            return response()->json([
                'message' => $exception->getMessage(),
                'data' => $file->fresh(['user', 'classroom']),
            ], 502);
        }

        return response()->json(['data' => $file->fresh(['user', 'classroom'])]);
    }

    public function notes(Request $request, UploadedFile $file)
    {
        $this->authorizeFileAccess($request, $file);

        abort_unless($file->notes_markdown, 404, 'No notes have been generated for this file yet.');

        return response()->json([
            'data' => [
                'file_id' => $file->id,
                'title' => $file->notes_title,
                'notes_markdown' => $file->notes_markdown,
                'metadata' => $file->notes_metadata ?? [],
                'generated_at' => $file->notes_generated_at,
                'status' => $file->status,
            ],
        ]);
    }

    public function destroy(Request $request, UploadedFile $file)
    {
        $this->authorizeFileAccess($request, $file);

        Storage::disk('local')->delete($file->path);
        $file->delete();

        return response()->noContent();
    }

    private function uploadValidationMessages(): array
    {
        return [
            'file.required' => $this->phpUploadLimitMessage(),
            'file.uploaded' => $this->phpUploadLimitMessage(),
            'file.file' => 'Le support choisi doit etre un fichier valide.',
            'file.max' => 'Le fichier ne doit pas depasser '.self::MAX_UPLOAD_MB.' MB.',
        ];
    }

    private function phpUploadLimitMessage(): string
    {
        return 'Le fichier n a pas ete recu par PHP. Si vous avez choisi un fichier, il depasse probablement la limite PHP locale actuelle: upload_max_filesize='
            .ini_get('upload_max_filesize')
            .', post_max_size='
            .ini_get('post_max_size')
            .'. Lancez le backend avec backend/start-local.ps1 ou augmentez ces valeurs dans php.ini.';
    }

    private function runTextExtraction(UploadedFile $file, AiContentService $aiContentService): UploadedFile
    {
        $file->forceFill([
            'status' => 'extracting',
            'processing_error' => null,
        ])->save();

        $result = $aiContentService->extractText($file);
        $text = trim($result['text'] ?? '');

        if ($text === '') {
            throw new RuntimeException('No readable text was found in this file.');
        }

        $file->forceFill([
            'status' => 'extracted',
            'extracted_text' => $text,
            'extraction_metadata' => $result['metadata'] ?? [],
            'extracted_at' => now(),
            'processing_error' => null,
        ])->save();

        return $file->fresh(['user', 'classroom']);
    }

    private function authorizeClassroomAccess(Request $request, Classroom $classroom)
    {
        $user = $request->user();

        if ($user->isAdmin() || $classroom->teacher_id === $user->id) {
            return;
        }

        if ($user->isStudent() && $classroom->students()->where('users.id', $user->id)->exists()) {
            return;
        }

        abort(403, 'You cannot attach files to this classroom.');
    }

    private function authorizeFileAccess(Request $request, UploadedFile $file)
    {
        $user = $request->user();

        if ($user->isAdmin() || $file->user_id === $user->id) {
            return;
        }

        if (! $file->classroom_id) {
            abort(403, 'You cannot access this file.');
        }

        $classroom = $file->classroom;

        if ($classroom && $classroom->teacher_id === $user->id) {
            return;
        }

        if ($classroom && $user->isStudent() && $classroom->students()->where('users.id', $user->id)->exists()) {
            return;
        }

        abort(403, 'You cannot access this file.');
    }
}
