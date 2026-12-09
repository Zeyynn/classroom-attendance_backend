<?php

namespace App\Http\Controllers;

use App\AttendanceStatus;
use App\Http\Requests\AttendanceRequest;
use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Attendance::with(['student', 'classroom'])->latest('id');

        if ($user->hasRole(Role::Student->value) && ! $user->hasAnyRole([Role::Admin->value, Role::Lecturer->value])) {
            $query->where('student_id', $user->student?->id ?? 0);
        }

        $query->when($request->classroom_id, fn ($q, $v) => $q->where('classroom_id', $v))
            ->when($request->student_id, fn ($q, $v) => $q->where('student_id', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v));

        return AttendanceResource::collection($query->paginate(15));
    }

    public function store(AttendanceRequest $request)
    {
        $attendance = Attendance::create($request->validated() + ['marked_by' => $request->user()->id]);
        return (new AttendanceResource($attendance))->response()->setStatusCode(201);
    }

    public function show(Request $request, Attendance $attendance)
    {
        $user = $request->user();
        if ($user->hasRole(Role::Student->value) && ! $user->hasAnyRole([Role::Admin->value, Role::Lecturer->value])
            && $attendance->student_id !== $user->student?->id) {
            abort(403);
        }

        return new AttendanceResource($attendance->load(['student', 'classroom']));
    }

    public function update(AttendanceRequest $request, Attendance $attendance)
    {
        $attendance->update($request->validated() + ['marked_by' => $request->user()->id]);
        return new AttendanceResource($attendance);
    }

    public function destroy(Attendance $attendance)
    {
        $attendance->delete();
        return response()->noContent();
    }

    /** Mark many students for one class in one call (upsert). */
    public function bulk(Request $request, Classroom $classroom)
    {
        $data = $request->validate([
            'records' => 'required|array|min:1',
            'records.*.student_id' => ['required', 'distinct', "exists:classroom_student,student_id,classroom_id,{$classroom->id}"],
            'records.*.status' => ['required', Rule::enum(AttendanceStatus::class)],
        ]);

        foreach ($data['records'] as $r) {
            Attendance::updateOrCreate(
                ['classroom_id' => $classroom->id, 'student_id' => $r['student_id']],
                ['status' => $r['status'], 'marked_by' => $request->user()->id],
            );
        }

        return AttendanceResource::collection($classroom->attendances()->latest('id')->get());
    }
}
