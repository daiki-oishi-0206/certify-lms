<?php

declare(strict_types=1);

namespace Tests\Unit\Policies;

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserPolicySettingsTest extends TestCase
{
    use RefreshDatabase;

    private UserPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new UserPolicy;
    }

    // No.1 受講生が自分のプロフィールを閲覧
    public function test_student_can_view_own_profile(): void
    {
        $student = User::factory()->student()->create();

        $this->assertTrue($this->policy->viewProfile($student, $student));
    }

    // No.2 コーチが自分のプロフィールを閲覧
    public function test_coach_can_view_own_profile(): void
    {
        $coach = User::factory()->coach()->create();

        $this->assertTrue($this->policy->viewProfile($coach, $coach));
    }

    // No.3 管理者が自分のプロフィールを閲覧
    public function test_admin_can_view_own_profile(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertTrue($this->policy->viewProfile($admin, $admin));
    }

    // No.4 他人のプロフィールを閲覧
    public function test_user_cannot_view_another_users_profile(): void
    {
        $user = User::factory()->student()->create();
        $other = User::factory()->student()->create();

        $this->assertFalse($this->policy->viewProfile($user, $other));
    }

    // No.5 受講生が自分のプロフィールを更新
    public function test_student_can_update_own_profile(): void
    {
        $student = User::factory()->student()->create();

        $this->assertTrue($this->policy->updateProfile($student, $student));
    }

    // No.6 コーチが自分のプロフィールを更新
    public function test_coach_can_update_own_profile(): void
    {
        $coach = User::factory()->coach()->create();

        $this->assertTrue($this->policy->updateProfile($coach, $coach));
    }

    // No.7 管理者が自分のプロフィールを更新
    public function test_admin_can_update_own_profile(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertTrue($this->policy->updateProfile($admin, $admin));
    }

    // No.8 他人のプロフィールを更新
    public function test_user_cannot_update_another_users_profile(): void
    {
        $user = User::factory()->student()->create();
        $other = User::factory()->student()->create();

        $this->assertFalse($this->policy->updateProfile($user, $other));
    }

    // No.9 コーチが自分の面談URLを更新
    public function test_coach_can_update_own_meeting_url(): void
    {
        $coach = User::factory()->coach()->create();

        $this->assertTrue($this->policy->updateMeetingUrl($coach, $coach));
    }

    // No.10 受講生が自分の面談URLを更新
    public function test_student_cannot_update_own_meeting_url(): void
    {
        $student = User::factory()->student()->create();

        $this->assertFalse($this->policy->updateMeetingUrl($student, $student));
    }

    // No.11 管理者が自分の面談URLを更新
    public function test_admin_cannot_update_own_meeting_url(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertFalse($this->policy->updateMeetingUrl($admin, $admin));
    }

    // No.12 コーチが他人の面談URLを更新
    public function test_coach_cannot_update_another_users_meeting_url(): void
    {
        $coach = User::factory()->coach()->create();
        $other = User::factory()->student()->create();

        $this->assertFalse($this->policy->updateMeetingUrl($coach, $other));
    }

    // No.13 受講生が自分のアバターを登録
    public function test_student_can_store_own_avatar(): void
    {
        $student = User::factory()->student()->create();

        $this->assertTrue($this->policy->storeAvatar($student, $student));
    }

    // No.14 コーチが自分のアバターを登録
    public function test_coach_can_store_own_avatar(): void
    {
        $coach = User::factory()->coach()->create();

        $this->assertTrue($this->policy->storeAvatar($coach, $coach));
    }

    // No.15 管理者が自分のアバターを登録
    public function test_admin_can_store_own_avatar(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertTrue($this->policy->storeAvatar($admin, $admin));
    }

    // No.16 他人のアバターを登録
    public function test_user_cannot_store_another_users_avatar(): void
    {
        $user = User::factory()->student()->create();
        $other = User::factory()->student()->create();

        $this->assertFalse($this->policy->storeAvatar($user, $other));
    }

    // No.17 受講生が自分のアバターを削除
    public function test_student_can_delete_own_avatar(): void
    {
        $student = User::factory()->student()->create();

        $this->assertTrue($this->policy->deleteAvatar($student, $student));
    }

    // No.18 コーチが自分のアバターを削除
    public function test_coach_can_delete_own_avatar(): void
    {
        $coach = User::factory()->coach()->create();

        $this->assertTrue($this->policy->deleteAvatar($coach, $coach));
    }

    // No.19 管理者が自分のアバターを削除
    public function test_admin_can_delete_own_avatar(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertTrue($this->policy->deleteAvatar($admin, $admin));
    }

    // No.20 他人のアバターを削除
    public function test_user_cannot_delete_another_users_avatar(): void
    {
        $user = User::factory()->student()->create();
        $other = User::factory()->student()->create();

        $this->assertFalse($this->policy->deleteAvatar($user, $other));
    }

    // No.21 受講生が自分のパスワードを変更
    public function test_student_can_update_own_password(): void
    {
        $student = User::factory()->student()->create();

        $this->assertTrue($this->policy->updatePassword($student, $student));
    }

    // No.22 コーチが自分のパスワードを変更
    public function test_coach_can_update_own_password(): void
    {
        $coach = User::factory()->coach()->create();

        $this->assertTrue($this->policy->updatePassword($coach, $coach));
    }

    // No.23 管理者が自分のパスワードを変更
    public function test_admin_can_update_own_password(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertTrue($this->policy->updatePassword($admin, $admin));
    }

    // No.24 他人のパスワードを変更
    public function test_user_cannot_update_another_users_password(): void
    {
        $user = User::factory()->student()->create();
        $other = User::factory()->student()->create();

        $this->assertFalse($this->policy->updatePassword($user, $other));
    }
}
