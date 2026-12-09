<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Lecturer;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private function world(): array
    {
        $lecturer = Lecturer::create(['user_id' => User::factory()->create()->id, 'name' => 'L']);
        $subject = Subject::create(['code' => 'CS1', 'name' => 'Intro', 'lecturer_id' => $lecturer->id]);
        $class = Classroom::create([
            'subject_id' => $subject->id, 'lecturer_id' => $lecturer->id,
            'name' => 'C', 'date' => now()->subMinutes(5),
        ]);
        $student = Student::create(['name' => 'S', 'email' => 's@x.com', 'matric_no' => 'M1']);
        $class->students()->attach($student);

        return [$class, $student];
    }

    public function test_create_validates_and_blocks_duplicates(): void
    {
        [$class, $student] = $this->world();
        $this->actingAsRole(Role::Lecturer);

        $this->postJson('/api/attendances', ['student_id' => 999, 'classroom_id' => 999, 'status' => 'Nope'])
            ->assertUnprocessable()->assertJsonValidationErrors(['student_id', 'classroom_id', 'status']);

        $p = ['student_id' => $student->id, 'classroom_id' => $class->id, 'status' => 'Late'];
        $this->postJson('/api/attendances', $p)->assertCreated()->assertJsonPath('data.status', 'Late');
        $this->postJson('/api/attendances', $p)->assertUnprocessable();
    }

    public function test_partial_patch_and_delete(): void
    {
        [$class, $student] = $this->world();
        $this->actingAsRole(Role::Lecturer);
        $a = Attendance::create(['student_id' => $student->id, 'classroom_id' => $class->id, 'status' => 'Present']);

        $this->patchJson("/api/attendances/{$a->id}", ['status' => 'Absent'])->assertOk();
        $this->assertSame('Absent', $a->fresh()->status->value);
        $this->deleteJson("/api/attendances/{$a->id}")->assertNoContent();
    }

    public function test_student_sees_only_own_attendance(): void
    {
        [$class, $student] = $this->world();
        $other = Student::create(['name' => 'O', 'email' => 'o@x.com', 'matric_no' => 'M2']);
        $class->students()->attach($other);
        Attendance::create(['student_id' => $student->id, 'classroom_id' => $class->id, 'status' => 'Present']);
        $theirs = Attendance::create(['student_id' => $other->id, 'classroom_id' => $class->id, 'status' => 'Absent']);

        $user = $this->actingAsRole(Role::Student);
        $student->update(['user_id' => $user->id]);

        $this->getJson('/api/attendances')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/attendances/{$theirs->id}")->assertForbidden();
    }

    public function test_bulk_marks_and_upserts(): void
    {
        [$class, $student] = $this->world();
        $this->actingAsRole(Role::Lecturer);

        $this->postJson("/api/classrooms/{$class->id}/attendances/bulk", ['records' => [
            ['student_id' => $student->id, 'status' => 'Present'],
        ]])->assertOk();
        $this->postJson("/api/classrooms/{$class->id}/attendances/bulk", ['records' => [
            ['student_id' => $student->id, 'status' => 'Absent'],
        ]])->assertOk();
        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseHas('attendances', ['status' => 'Absent']);

        $this->postJson("/api/classrooms/{$class->id}/attendances/bulk", ['records' => [
            ['student_id' => 999, 'status' => 'Present'],
        ]])->assertUnprocessable();
    }

    public function test_qr_checkin_flow(): void
    {
        [$class, $student] = $this->world();

        $this->actingAsRole(Role::Lecturer);
        $code = $this->postJson("/api/classrooms/{$class->id}/checkin-code")->assertCreated()->json('code');

        $user = $this->actingAsRole(Role::Student);
        $this->postJson('/api/checkin', ['code' => $code])->assertForbidden(); // no student profile

        $student->update(['user_id' => $user->id]);
        $user->unsetRelation('student'); // actingAs reuses one instance; real requests load fresh
        $this->postJson('/api/checkin', ['code' => 'BADCODE1'])->assertUnprocessable();
        $this->postJson('/api/checkin', ['code' => strtolower($code)])
            ->assertOk()->assertJsonPath('data.status', 'Present');
    }

    public function test_checkin_late_and_not_enrolled(): void
    {
        [$class, $student] = $this->world();
        $class->update(['date' => now()->subHour()]);

        $this->actingAsRole(Role::Lecturer);
        $code = $this->postJson("/api/classrooms/{$class->id}/checkin-code")->json('code');

        $user = $this->actingAsRole(Role::Student);
        $student->update(['user_id' => $user->id]);
        $this->postJson('/api/checkin', ['code' => $code])->assertOk()->assertJsonPath('data.status', 'Late');

        $class->students()->detach($student);
        $this->postJson('/api/checkin', ['code' => $code])->assertForbidden();
    }

    public function test_reports(): void
    {
        [$class, $student] = $this->world();
        $other = Student::create(['name' => 'O', 'email' => 'o@x.com', 'matric_no' => 'M2']);
        $class->students()->attach($other);
        Attendance::create(['student_id' => $student->id, 'classroom_id' => $class->id, 'status' => 'Present']);
        Attendance::create(['student_id' => $other->id, 'classroom_id' => $class->id, 'status' => 'Absent']);

        $this->actingAsRole(Role::Lecturer);
        $this->getJson("/api/classrooms/{$class->id}/report")
            ->assertOk()->assertJsonPath('data.attendance_rate', 50)->assertJsonPath('data.enrolled', 2);
        $this->getJson("/api/students/{$student->id}/report")->assertOk()->assertJsonPath('data.present', 1);

        $user = $this->actingAsRole(Role::Student);
        $student->update(['user_id' => $user->id]);
        $this->getJson("/api/students/{$student->id}/report")->assertOk();
        $this->getJson("/api/students/{$other->id}/report")->assertForbidden();
        $this->getJson("/api/classrooms/{$class->id}/report")->assertForbidden();
    }

    public function test_enroll_and_unenroll(): void
    {
        [$class] = $this->world();
        $new = Student::create(['name' => 'N', 'email' => 'n@x.com', 'matric_no' => 'M3']);
        $this->actingAsRole(Role::Lecturer);

        $this->postJson("/api/classrooms/{$class->id}/students", ['student_ids' => [$new->id]])->assertOk();
        $this->assertDatabaseCount('classroom_student', 2);
        $this->deleteJson("/api/classrooms/{$class->id}/students/{$new->id}")->assertNoContent();
        $this->assertDatabaseCount('classroom_student', 1);
    }
}
