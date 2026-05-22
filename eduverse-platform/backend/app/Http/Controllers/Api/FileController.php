<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\UploadedFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FileController extends Controller
{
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
            'file' => ['required', 'file', 'max:20480'],
            'classroom_id' => ['nullable', Rule::exists('classrooms', 'id')],
        ]);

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

    public function destroy(Request $request, UploadedFile $file)
    {
        $this->authorizeFileAccess($request, $file);

        Storage::disk('local')->delete($file->path);
        $file->delete();

        return response()->noContent();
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
