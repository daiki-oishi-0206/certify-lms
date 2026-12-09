<?php

declare(strict_types=1);

namespace Tests\Unit\Policies;

use App\Models\Certification;
use App\Models\CertificationCoachAssignment;
use App\Models\Enrollment;
use App\Models\EnrollmentNote;
use App\Models\User;
use App\Policies\EnrollmentNotePolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EnrollmentNotePolicyTest extends TestCase
{
    use RefreshDatabase;

    // No.1 viewAny：管理者
    public function test_admin_can_view_any_notes(): void
    {
        $admin = User::factory()->admin()->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertTrue($policy->viewAny($admin));
    }

    // No.2 viewAny：コーチ
    public function test_coach_can_view_any_notes(): void
    {
        $coach = User::factory()->coach()->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertTrue($policy->viewAny($coach));
    }

    // No.3 viewAny：受講生
    public function test_student_cannot_view_any_notes(): void
    {
        $student = User::factory()->student()->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertFalse($policy->viewAny($student));
    }

    // No.4 view：管理者
    public function test_admin_can_view_note(): void
    {
        $admin = User::factory()->admin()->create();
        $note = EnrollmentNote::factory()->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertTrue($policy->view($admin, $note));
    }

    // No.5 view：担当コーチ
    public function test_assigned_coach_can_view_note(): void
    {
        $coach = User::factory()->coach()->create();
        $enrollment = $this->createEnrollmentForCoach($coach);
        $note = EnrollmentNote::factory()->for($enrollment)->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertTrue($policy->view($coach, $note));
    }

    // No.6 view：未担当コーチ
    public function test_unassigned_coach_cannot_view_note(): void
    {
        $coach = User::factory()->coach()->create();
        $enrollment = Enrollment::factory()->create();
        $note = EnrollmentNote::factory()->for($enrollment)->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertFalse($policy->view($coach, $note));
    }

    // No.7 view：受講生
    public function test_student_cannot_view_note(): void
    {
        $student = User::factory()->student()->create();
        $note = EnrollmentNote::factory()->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertFalse($policy->view($student, $note));
    }

    // No.8 create：管理者
    public function test_admin_can_create_note(): void
    {
        $admin = User::factory()->admin()->create();
        $enrollment = Enrollment::factory()->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertTrue($policy->create($admin, $enrollment));
    }

    // No.9 create：担当コーチ
    public function test_assigned_coach_can_create_note(): void
    {
        $coach = User::factory()->coach()->create();
        $enrollment = $this->createEnrollmentForCoach($coach);
        $policy = new EnrollmentNotePolicy;

        $this->assertTrue($policy->create($coach, $enrollment));
    }

    // No.10 create：未担当コーチ
    public function test_unassigned_coach_cannot_create_note(): void
    {
        $coach = User::factory()->coach()->create();
        $enrollment = Enrollment::factory()->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertFalse($policy->create($coach, $enrollment));
    }

    // No.11 create：受講生
    public function test_student_cannot_create_note(): void
    {
        $student = User::factory()->student()->create();
        $enrollment = Enrollment::factory()->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertFalse($policy->create($student, $enrollment));
    }

    // No.12 update：管理者
    public function test_admin_can_update_note(): void
    {
        $admin = User::factory()->admin()->create();
        $note = EnrollmentNote::factory()->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertTrue($policy->update($admin, $note));
    }

    // No.13 update：投稿者本人の担当コーチ
    public function test_assigned_coach_can_update_own_note(): void
    {
        $coach = User::factory()->coach()->create();
        $enrollment = $this->createEnrollmentForCoach($coach);
        $note = EnrollmentNote::factory()
            ->for($enrollment)
            ->for($coach, 'author')
            ->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertTrue($policy->update($coach, $note));
    }

    // No.14 update：投稿者本人の未担当コーチ
    public function test_unassigned_coach_cannot_update_own_note(): void
    {
        $coach = User::factory()->coach()->create();
        $enrollment = Enrollment::factory()->create();
        $note = EnrollmentNote::factory()
            ->for($enrollment)
            ->for($coach, 'author')
            ->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertFalse($policy->update($coach, $note));
    }

    // No.15 update：他コーチのメモ
    public function test_assigned_coach_cannot_update_other_coachs_note(): void
    {
        $coach = User::factory()->coach()->create();
        $otherCoach = User::factory()->coach()->create();
        $enrollment = $this->createEnrollmentForCoach($coach);
        $note = EnrollmentNote::factory()
            ->for($enrollment)
            ->for($otherCoach, 'author')
            ->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertFalse($policy->update($coach, $note));
    }

    // No.16 update：受講生
    public function test_student_cannot_update_note(): void
    {
        $student = User::factory()->student()->create();
        $note = EnrollmentNote::factory()->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertFalse($policy->update($student, $note));
    }

    // No.17 delete：管理者
    public function test_admin_can_delete_note(): void
    {
        $admin = User::factory()->admin()->create();
        $note = EnrollmentNote::factory()->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertTrue($policy->delete($admin, $note));
    }

    // No.18 delete：投稿者本人の担当コーチ
    public function test_assigned_coach_can_delete_own_note(): void
    {
        $coach = User::factory()->coach()->create();
        $enrollment = $this->createEnrollmentForCoach($coach);
        $note = EnrollmentNote::factory()
            ->for($enrollment)
            ->for($coach, 'author')
            ->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertTrue($policy->delete($coach, $note));
    }

    // No.19 delete：他コーチのメモ
    public function test_assigned_coach_cannot_delete_other_coachs_note(): void
    {
        $coach = User::factory()->coach()->create();
        $otherCoach = User::factory()->coach()->create();
        $enrollment = $this->createEnrollmentForCoach($coach);
        $note = EnrollmentNote::factory()
            ->for($enrollment)
            ->for($otherCoach, 'author')
            ->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertFalse($policy->delete($coach, $note));
    }

    // No.20 delete：受講生
    public function test_student_cannot_delete_note(): void
    {
        $student = User::factory()->student()->create();
        $note = EnrollmentNote::factory()->create();
        $policy = new EnrollmentNotePolicy;

        $this->assertFalse($policy->delete($student, $note));
    }

    private function createEnrollmentForCoach(User $coach): Enrollment
    {
        $admin = User::factory()->admin()->create();
        $certification = Certification::factory()->published()->create();

        CertificationCoachAssignment::create([
            'id' => (string) Str::ulid(),
            'certification_id' => $certification->id,
            'user_id' => $coach->id,
            'assigned_by_user_id' => $admin->id,
            'assigned_at' => now(),
        ]);

        return Enrollment::factory()
            ->for($certification)
            ->create();
    }
}
