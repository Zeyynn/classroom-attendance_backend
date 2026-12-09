<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClassroomRequest;
use App\Http\Resources\ClassroomResource;
use App\Models\Classroom;
use Illuminate\Http\Request;

class ClassroomController extends Controller
{
    public function index()
    {
        return ClassroomResource::collection(
            Classroom::with(['subject', 'lecturer'])->latest('id')->paginate(15)
        );
    }

    public function store(ClassroomRequest $request)
    {
        $classroom = Classroom::create($request->validated());
        return (new ClassroomResource($classroom->load(['subject', 'lecturer'])))
            ->response()->setStatusCode(201);
    }

    public function show(Classroom $classroom)
    {
        return new ClassroomResource($classroom->load(['subject', 'lecturer', 'students']));
    }

    public function update(ClassroomRequest $request, Classroom $classroom)
    {
        $classroom->update($request->validated());
        return new ClassroomResource($classroom->load(['subject', 'lecturer']));
    }

    public function destroy(Classroom $classroom)
    {
        $classroom->delete();
        return response()->noContent();
    }

    /** Replace-free enrollment: attach given students, keep existing. */
    public function enroll(Request $request, Classroom $classroom)
    {
        $data = $request->validate([
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'integer|exists:students,id',
        ]);
        $classroom->students()->syncWithoutDetaching($data['student_ids']);

        return new ClassroomResource($classroom->load('students'));
    }

    public function unenroll(Classroom $classroom, int $student)
    {
        $classroom->students()->detach($student);
        return response()->noContent();
    }
}
