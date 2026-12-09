<?php

namespace App\Http\Controllers;

use App\AttendanceStatus;
use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Models\Classroom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CheckInController extends Controller
{
    private const LATE_AFTER_MINUTES = 15;

    /** Lecturer: open a check-in window. Frontend renders `code` as QR. */
    public function open(Request $request, Classroom $classroom)
    {
        $minutes = $request->validate(['minutes' => 'nullable|integer|min:1|max:240'])['minutes'] ?? 15;

        do {
            $code = Str::upper(Str::random(8));
        } while (Cache::has("checkin:$code"));

        $expires = now()->addMinutes($minutes);
        Cache::put("checkin:$code", $classroom->id, $expires);

        return response()->json(['code' => $code, 'classroom_id' => $classroom->id, 'expires_at' => $expires], 201);
    }

    /** Student: submit code to mark self present (late if after class start + 15min). */
    public function submit(Request $request)
    {
        $code = Str::upper($request->validate(['code' => 'required|string'])['code']);

        $classroomId = Cache::get("checkin:$code");
        abort_unless($classroomId, 422, 'Invalid or expired check-in code.');

        $student = $request->user()->student;
        abort_unless($student, 403, 'No student profile linked to this account.');

        $classroom = Classroom::findOrFail($classroomId);
        abort_unless($classroom->students()->whereKey($student->id)->exists(), 403, 'Not enrolled in this class.');

        $late = $classroom->date && now()->greaterThan($classroom->date->copy()->addMinutes(self::LATE_AFTER_MINUTES));

        $attendance = Attendance::updateOrCreate(
            ['student_id' => $student->id, 'classroom_id' => $classroom->id],
            [
                'status' => $late ? AttendanceStatus::Late : AttendanceStatus::Present,
                'checked_in_at' => now(),
            ],
        );

        return (new AttendanceResource($attendance))->response()->setStatusCode(200);
    }
}
