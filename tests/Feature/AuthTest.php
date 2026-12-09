<?php

namespace Tests\Feature;

use App\Models\User;
use App\Role;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_returns_token_and_student_role(): void
    {
        $this->seed(RoleSeeder::class);
        $this->postJson('/api/register', [
            'name' => 'A', 'email' => 'a@x.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertCreated()->assertJsonStructure(['token']);

        $this->assertTrue(User::where('email', 'a@x.com')->first()->hasRole('student'));
    }

    public function test_login(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password123')]);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnauthorized();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password123'])
            ->assertOk()->assertJsonStructure(['token']);
    }

    public function test_routes_require_token(): void
    {
        foreach (['students', 'classrooms', 'attendances', 'subjects', 'lecturers', 'me'] as $r) {
            $this->getJson("/api/$r")->assertUnauthorized();
        }
    }

    public function test_logout_revokes_token(): void
    {
        $token = User::factory()->create()->createToken('t')->plainTextToken;
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_only_admin_sets_roles(): void
    {
        $target = User::factory()->create();
        $this->actingAsRole(Role::Lecturer);
        $this->putJson("/api/users/{$target->id}/roles", ['roles' => ['admin']])->assertForbidden();

        $this->actingAsRole(Role::Admin);
        $this->putJson("/api/users/{$target->id}/roles", ['roles' => ['lecturer']])->assertOk();
        $this->assertTrue($target->fresh()->hasRole('lecturer'));
        $this->putJson("/api/users/{$target->id}/roles", ['roles' => ['root']])->assertUnprocessable();
    }
}
