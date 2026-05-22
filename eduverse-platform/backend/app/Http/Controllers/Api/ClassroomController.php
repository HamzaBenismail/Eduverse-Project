<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClassroomController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            $classrooms = Classroom::with('teacher')->withCount('students')->latest()->get();
        } elseif ($user->isTeacher()) {
            $classrooms = $user->teachingClassrooms()->withCount('students')->latest()->get();
        } else {
            $classrooms = $user->enrolledClassrooms()->with('teacher')->latest('classrooms.created_at')->get();
        }

        return response()->json(['data' => $classrooms]);
    }

    public function store(Request $request)
    {
        $this->ensureTeacher($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'default_ai_level' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $classroom = Classroom::create([
            'teacher_id' => $request->user()->id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'default_ai_level' => $data['default_ai_level'] ?? 0,
        ]);

        return response()->json(['data' => $classroom->load('teacher')], 201);
    }

    public function show(Request $request, Classroom $classroom)
    {
        $this->authorizeClassroomView($request, $classroom);

        return response()->json([
            'data' => $classroom->load('teacher')->loadCount('students'),
        ]);
    }

    public function update(Request $request, Classroom $classroom)
    {
        $this->authorizeClassroomManagement($request, $classroom);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'default_ai_level' => ['sometimes', 'required', 'integer', 'min:0', 'max:100'],
        ]);

        $classroom->update($data);

        return response()->json(['data' => $classroom->fresh()->load('teacher')]);
    }

    public function destroy(Request $request, Classroom $classroom)
    {
        $this->authorizeClassroomManagement($request, $classroom);

        $classroom->delete();

        return response()->noContent();
    }

    public function join(Request $request)
    {
        abort_unless($request->user()->isStudent(), 403, 'Only students can join classrooms.');

        $data = $request->validate([
            'invite_code' => ['required', 'string', Rule::exists('classrooms', 'invite_code')],
        ]);

        $classroom = Classroom::where('invite_code', $data['invite_code'])->firstOrFail();
        $classroom->students()->syncWithoutDetaching([
            $request->user()->id => ['joined_at' => now()],
        ]);

        return response()->json([
            'data' => $classroom->load('teacher'),
            'message' => 'Classroom joined successfully.',
        ]);
    }

    public function students(Request $request, Classroom $classroom)
    {
        $this->authorizeClassroomManagement($request, $classroom);

        return response()->json([
            'data' => $classroom->students()->orderBy('name')->get(),
        ]);
    }

    private function ensureTeacher(Request $request)
    {
        abort_unless($request->user()->isTeacher(), 403, 'Only teachers can create classrooms.');
    }

    private function authorizeClassroomView(Request $request, Classroom $classroom)
    {
        $user = $request->user();

        if ($user->isAdmin() || $classroom->teacher_id === $user->id) {
            return;
        }

        if ($user->isStudent() && $classroom->students()->where('users.id', $user->id)->exists()) {
            return;
        }

        abort(403, 'You cannot access this classroom.');
    }

    private function authorizeClassroomManagement(Request $request, Classroom $classroom)
    {
        $user = $request->user();

        if ($user->isAdmin() || $classroom->teacher_id === $user->id) {
            return;
        }

        abort(403, 'You cannot manage this classroom.');
    }
}
