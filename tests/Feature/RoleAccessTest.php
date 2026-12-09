<?php

namespace Tests\Feature;

use App\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_cannot_write_or_list_staff_data(): void
    {
        $this->actingAsRole(Role::Student);
        $this->getJson('/api/students')->assertForbidden();
        $this->postJson('/api/students', [])->assertForbidden();
        $this->postJson('/api/attendances', [])->assertForbidden();
        $this->getJson('/api/subjects')->assertOk();
    }

    public function test_lecturer_cannot_manage_students_but_can_read(): void
    {
        $this->actingAsRole(Role::Lecturer);
        $this->getJson('/api/students')->assertOk();
        $this->postJson('/api/students', [])->assertForbidden();
        $subject = \App\Models\Subject::create(['code' => 'X1', 'name' => 'X']);
        $this->deleteJson("/api/subjects/{$subject->id}")->assertForbidden();
    }

    public function test_admin_student_crud(): void
    {
        $this->actingAsRole(Role::Admin);
        $this->postJson('/api/students', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'matric_no']);

        $p = ['name' => 'S', 'email' => 's@x.com', 'matric_no' => 'M1'];
        $id = $this->postJson('/api/students', $p)->assertCreated()->json('data.id');
        $this->postJson('/api/students', $p)->assertUnprocessable();

        $this->patchJson("/api/students/$id", ['email' => 's@x.com', 'name' => 'New'])
            ->assertOk()->assertJsonPath('data.name', 'New');
        $this->getJson('/api/students')->assertOk()->assertJsonStructure(['data', 'links', 'meta']);
        $this->deleteJson("/api/students/$id")->assertNoContent();
        $this->getJson("/api/students/$id")->assertNotFound();
    }

    public function test_lecturer_create_assigns_role(): void
    {
        $this->actingAsRole(Role::Admin);
        $user = \App\Models\User::factory()->create();
        $this->postJson('/api/lecturers', ['user_id' => $user->id, 'name' => 'L', 'department' => 'Physics'])
            ->assertCreated()->assertJsonPath('data.department', 'Physics');
        $this->assertTrue($user->fresh()->hasRole('lecturer'));
        $this->postJson('/api/lecturers', ['user_id' => $user->id, 'name' => 'L'])->assertUnprocessable();
    }
}
