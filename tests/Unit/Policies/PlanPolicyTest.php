<?php

declare(strict_types=1);

namespace Tests\Unit\Policies;

use App\Models\Plan;
use App\Models\User;
use App\Policies\PlanPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PlanPolicy の認可判定を検証する Unit テスト。
 * admin: 全 ability 可 / coach・student: 全 ability 不可 を網羅する。
 */
class PlanPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_any(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertTrue((new PlanPolicy)->viewAny($admin));
    }

    public function test_coach_cannot_view_any(): void
    {
        $coach = User::factory()->coach()->create();

        $this->assertFalse((new PlanPolicy)->viewAny($coach));
    }

    public function test_student_cannot_view_any(): void
    {
        $student = User::factory()->student()->create();

        $this->assertFalse((new PlanPolicy)->viewAny($student));
    }

    public function test_admin_can_view_plan(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create();

        $this->assertTrue((new PlanPolicy)->view($admin, $plan));
    }

    public function test_coach_cannot_view_plan(): void
    {
        $coach = User::factory()->coach()->create();
        $plan = Plan::factory()->create();

        $this->assertFalse((new PlanPolicy)->view($coach, $plan));
    }

    public function test_student_cannot_view_plan(): void
    {
        $student = User::factory()->student()->create();
        $plan = Plan::factory()->create();

        $this->assertFalse((new PlanPolicy)->view($student, $plan));
    }

    public function test_admin_can_create_plan(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertTrue((new PlanPolicy)->create($admin));
    }

    public function test_coach_cannot_create_plan(): void
    {
        $coach = User::factory()->coach()->create();

        $this->assertFalse((new PlanPolicy)->create($coach));
    }

    public function test_student_cannot_create_plan(): void
    {
        $student = User::factory()->student()->create();

        $this->assertFalse((new PlanPolicy)->create($student));
    }

    public function test_admin_can_update_plan(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create();

        $this->assertTrue((new PlanPolicy)->update($admin, $plan));
    }

    public function test_coach_cannot_update_plan(): void
    {
        $coach = User::factory()->coach()->create();
        $plan = Plan::factory()->create();

        $this->assertFalse((new PlanPolicy)->update($coach, $plan));
    }

    public function test_student_cannot_update_plan(): void
    {
        $student = User::factory()->student()->create();
        $plan = Plan::factory()->create();

        $this->assertFalse((new PlanPolicy)->update($student, $plan));
    }

    public function test_admin_can_delete_plan(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create();

        $this->assertTrue((new PlanPolicy)->delete($admin, $plan));
    }

    public function test_coach_cannot_delete_plan(): void
    {
        $coach = User::factory()->coach()->create();
        $plan = Plan::factory()->create();

        $this->assertFalse((new PlanPolicy)->delete($coach, $plan));
    }

    public function test_student_cannot_delete_plan(): void
    {
        $student = User::factory()->student()->create();
        $plan = Plan::factory()->create();

        $this->assertFalse((new PlanPolicy)->delete($student, $plan));
    }

    public function test_admin_can_publish_plan(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create();

        $this->assertTrue((new PlanPolicy)->publish($admin, $plan));
    }

    public function test_coach_cannot_publish_plan(): void
    {
        $coach = User::factory()->coach()->create();
        $plan = Plan::factory()->create();

        $this->assertFalse((new PlanPolicy)->publish($coach, $plan));
    }

    public function test_student_cannot_publish_plan(): void
    {
        $student = User::factory()->student()->create();
        $plan = Plan::factory()->create();

        $this->assertFalse((new PlanPolicy)->publish($student, $plan));
    }

    public function test_admin_can_archive_plan(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create();

        $this->assertTrue((new PlanPolicy)->archive($admin, $plan));
    }

    public function test_coach_cannot_archive_plan(): void
    {
        $coach = User::factory()->coach()->create();
        $plan = Plan::factory()->create();

        $this->assertFalse((new PlanPolicy)->archive($coach, $plan));
    }

    public function test_student_cannot_archive_plan(): void
    {
        $student = User::factory()->student()->create();
        $plan = Plan::factory()->create();

        $this->assertFalse((new PlanPolicy)->archive($student, $plan));
    }

    public function test_admin_can_unarchive_plan(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create();

        $this->assertTrue((new PlanPolicy)->unarchive($admin, $plan));
    }

    public function test_coach_cannot_unarchive_plan(): void
    {
        $coach = User::factory()->coach()->create();
        $plan = Plan::factory()->create();

        $this->assertFalse((new PlanPolicy)->unarchive($coach, $plan));
    }

    public function test_student_cannot_unarchive_plan(): void
    {
        $student = User::factory()->student()->create();
        $plan = Plan::factory()->create();

        $this->assertFalse((new PlanPolicy)->unarchive($student, $plan));
    }
}
