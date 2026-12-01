<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentSelfServiceTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(): Student
    {
        $user = User::factory()->create([
            'role' => User::ROLE_STUDENT,
            'name' => 'Original Student Name',
            'email' => 'original.student@example.test',
            'password' => 'Current-Student-Password-2026',
        ]);

        return Student::create([
            'user_id' => $user->id,
            'student_number' => 'SIMS-SELF-001',
            'year_level' => 2,
            'status' => 'active',
        ]);
    }

    public function test_student_profile_displays_name_and_email_without_edit_controls(): void
    {
        $student = $this->createStudent();

        $this->actingAs($student->user)
            ->get(route('student.profile'))
            ->assertOk()
            ->assertSee('Original Student Name')
            ->assertSee('original.student@example.test')
            ->assertSee('Name and email changes must be requested from the registrar.')
            ->assertDontSee('name="name"', false)
            ->assertDontSee('name="email"', false)
            ->assertDontSee('Save personal information');
    }

    public function test_student_cannot_update_name_or_email_through_a_direct_request(): void
    {
        $student = $this->createStudent();

        $this->actingAs($student->user)
            ->patch('/student/profile', [
                'name' => 'Unauthorized Name Change',
                'email' => 'unauthorized.change@example.test',
            ])
            ->assertMethodNotAllowed();

        $this->assertDatabaseHas('users', [
            'id' => $student->user_id,
            'name' => 'Original Student Name',
            'email' => 'original.student@example.test',
        ]);
    }

    public function test_student_can_change_password_with_current_password(): void
    {
        $student = $this->createStudent();
        $newPassword = 'New-Student-Password-2026';

        $this->actingAs($student->user)
            ->put(route('student.password.update'), [
                'current_password' => 'Current-Student-Password-2026',
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check($newPassword, $student->user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $student->user_id,
            'action' => 'student.password_changed',
        ]);
    }

    public function test_student_cannot_change_password_with_an_incorrect_current_password(): void
    {
        $student = $this->createStudent();

        $this->actingAs($student->user)
            ->from(route('student.profile'))
            ->put(route('student.password.update'), [
                'current_password' => 'incorrect-current-password',
                'password' => 'Another-Student-Password-2026',
                'password_confirmation' => 'Another-Student-Password-2026',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check(
            'Current-Student-Password-2026',
            $student->user->fresh()->password,
        ));
    }
}
