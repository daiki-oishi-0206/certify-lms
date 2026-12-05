<?php

declare(strict_types=1);

namespace Tests\Unit\Policies;

use App\Models\Certification;
use App\Models\CertificationCoachAssignment;
use App\Models\Enrollment;
use App\Models\EnrollmentGoal;
use App\Models\User;
use App\Policies\EnrollmentGoalPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * EnrollmentGoalPolicyの認可判定を検証するUnitテスト。
 *
 * view: admin全可 / student本人 / coach担当資格のみ
 * create: student本人のEnrollmentのみ
 * update・delete・markAchieved・unmarkAchieved: student本人のみ
 */
class EnrollmentGoalPolicyTest extends TestCase
{
    use RefreshDatabase;

    // No.1 管理者が目標を閲覧
    public function test_admin_can_view_any_goal(): void
    {
        $admin = User::factory()->admin()->create();
        $enrollment = Enrollment::factory()->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertTrue($policy->view($admin, $goal));
    }

    // No.2 受講生が自分の目標を閲覧
    public function test_student_can_view_own_goal(): void
    {
        $student = User::factory()->student()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertTrue($policy->view($student, $goal));
    }

    // No.3 受講生が他人の目標を閲覧
    public function test_student_cannot_view_other_students_goal(): void
    {
        $student = User::factory()->student()->create();
        $other = User::factory()->student()->create();
        $enrollment = Enrollment::factory()->for($other)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertFalse($policy->view($student, $goal));
    }

    // No.4 担当コーチが受講生の目標を閲覧
    public function test_assigned_coach_can_view_goal(): void
    {
        $coach = User::factory()->coach()->create();
        $admin = User::factory()->admin()->create();
        $certification = Certification::factory()->published()->create();

        CertificationCoachAssignment::create([
            'id' => (string) Str::ulid(),
            'certification_id' => $certification->id,
            'user_id' => $coach->id,
            'assigned_by_user_id' => $admin->id,
            'assigned_at' => now(),
        ]);

        $enrollment = Enrollment::factory()
            ->for($certification)
            ->create();

        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertTrue($policy->view($coach, $goal));
    }

    // No.5 未担当コーチが受講生の目標を閲覧
    public function test_unassigned_coach_cannot_view_goal(): void
    {
        $coach = User::factory()->coach()->create();
        $certification = Certification::factory()->published()->create();

        $enrollment = Enrollment::factory()
            ->for($certification)
            ->create();

        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertFalse($policy->view($coach, $goal));
    }

    // No.6 受講生が自分のEnrollmentに目標を作成
    public function test_student_can_create_goal_for_own_enrollment(): void
    {
        $student = User::factory()->student()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertTrue($policy->create($student, $enrollment));
    }

    // No.7 受講生が他人のEnrollmentに目標を作成
    public function test_student_cannot_create_goal_for_other_enrollment(): void
    {
        $student = User::factory()->student()->create();
        $other = User::factory()->student()->create();
        $enrollment = Enrollment::factory()->for($other)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertFalse($policy->create($student, $enrollment));
    }

    // No.8 コーチが目標を作成
    public function test_coach_cannot_create_goal(): void
    {
        $coach = User::factory()->coach()->create();
        $enrollment = Enrollment::factory()->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertFalse($policy->create($coach, $enrollment));
    }

    // No.9 管理者が目標を作成
    public function test_admin_cannot_create_goal(): void
    {
        $admin = User::factory()->admin()->create();
        $enrollment = Enrollment::factory()->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertFalse($policy->create($admin, $enrollment));
    }

    // No.10 受講生が自分の目標を更新
    public function test_student_can_update_own_goal(): void
    {
        $student = User::factory()->student()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertTrue($policy->update($student, $goal));
    }

    // No.11 受講生が他人の目標を更新
    public function test_student_cannot_update_other_students_goal(): void
    {
        $student = User::factory()->student()->create();
        $other = User::factory()->student()->create();
        $enrollment = Enrollment::factory()->for($other)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertFalse($policy->update($student, $goal));
    }

    // No.12 コーチが目標を更新
    public function test_coach_cannot_update_goal(): void
    {
        $coach = User::factory()->coach()->create();
        $enrollment = Enrollment::factory()->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertFalse($policy->update($coach, $goal));
    }

    // No.13 管理者が目標を更新
    public function test_admin_cannot_update_goal(): void
    {
        $admin = User::factory()->admin()->create();
        $enrollment = Enrollment::factory()->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertFalse($policy->update($admin, $goal));
    }

    // No.14 受講生が自分の目標を削除
    public function test_student_can_delete_own_goal(): void
    {
        $student = User::factory()->student()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertTrue($policy->delete($student, $goal));
    }

    // No.15 受講生が他人の目標を削除
    public function test_student_cannot_delete_other_students_goal(): void
    {
        $student = User::factory()->student()->create();
        $other = User::factory()->student()->create();
        $enrollment = Enrollment::factory()->for($other)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertFalse($policy->delete($student, $goal));
    }

    // No.16 コーチが目標を削除
    public function test_coach_cannot_delete_goal(): void
    {
        $coach = User::factory()->coach()->create();
        $enrollment = Enrollment::factory()->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertFalse($policy->delete($coach, $goal));
    }

    // No.17 管理者が目標を削除
    public function test_admin_cannot_delete_goal(): void
    {
        $admin = User::factory()->admin()->create();
        $enrollment = Enrollment::factory()->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertFalse($policy->delete($admin, $goal));
    }

    // No.18 受講生が自分の目標を達成済みにする
    public function test_student_can_mark_own_goal_as_achieved(): void
    {
        $student = User::factory()->student()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertTrue($policy->markAchieved($student, $goal));
    }

    // No.19 受講生が他人の目標を達成済みにする
    public function test_student_cannot_mark_other_students_goal_as_achieved(): void
    {
        $student = User::factory()->student()->create();
        $other = User::factory()->student()->create();
        $enrollment = Enrollment::factory()->for($other)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertFalse($policy->markAchieved($student, $goal));
    }

    // No.20 受講生が自分の目標を未達成に戻す
    public function test_student_can_unmark_own_goal_as_achieved(): void
    {
        $student = User::factory()->student()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->achieved()->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertTrue($policy->unmarkAchieved($student, $goal));
    }

    // No.21 受講生が他人の目標を未達成に戻す
    public function test_student_cannot_unmark_other_students_goal_as_achieved(): void
    {
        $student = User::factory()->student()->create();
        $other = User::factory()->student()->create();
        $enrollment = Enrollment::factory()->for($other)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->achieved()->create();
        $policy = new EnrollmentGoalPolicy;

        $this->assertFalse($policy->unmarkAchieved($student, $goal));
    }
}
