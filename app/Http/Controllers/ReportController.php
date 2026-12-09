<?php

namespace App\Http\Controllers;

use App\AttendanceStatus;
use App\Models\Classroom;
use App\Models\Student;
use App\Role;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /** Rate = (Present + Late) / recorded sessions. */
    public function student(Request $request, Student $student)
    {
        $user = $request->user();
        abort_unless(
            $user->hasAnyRole([Role::Admin->value, Role::Lecturer->value]) || $student->user_id === $user->id,
            403
        );

        $counts = $student->attendances()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return response()->json(['data' => ['student_id' => $student->id] + $this->summary($counts)]);
    }

    public function classroom(Classroom $classroom)
    {
        $counts = $classroom->attendances()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return response()->json(['data' => [
            'classroom_id' => $classroom->id,
            'enrolled' => $classroom->students()->count(),
        ] + $this->summary($counts)]);
    }

    private function summary($counts): array
    {
        $present = (int) ($counts[AttendanceStatus::Present->value] ?? 0);
        $late = (int) ($counts[AttendanceStatus::Late->value] ?? 0);
        $absent = (int) ($counts[AttendanceStatus::Absent->value] ?? 0);
        $total = $present + $late + $absent;

        return [
            'present' => $present,
            'late' => $late,
            'absent' => $absent,
            'total' => $total,
            'attendance_rate' => $total ? round((($present + $late) / $total) * 100, 1) : null,
        ];
    }
}
