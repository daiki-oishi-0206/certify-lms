<?php

declare(strict_types=1);

namespace Tests\Unit\Policies;

use App\Models\Announcement;
use App\Models\User;
use App\Policies\AnnouncementPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnouncementPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_any_announcements(): void
    {
        // No.1 管理者がお知らせ一覧を閲覧
        $admin = User::factory()->admin()->create();

        $this->assertTrue((new AnnouncementPolicy)->viewAny($admin));
    }

    public function test_coach_cannot_view_any_announcements(): void
    {
        // No.2 コーチがお知らせ一覧を閲覧
        $coach = User::factory()->coach()->create();

        $this->assertFalse((new AnnouncementPolicy)->viewAny($coach));
    }

    public function test_student_cannot_view_any_announcements(): void
    {
        // No.3 受講生がお知らせ一覧を閲覧
        $student = User::factory()->student()->create();

        $this->assertFalse((new AnnouncementPolicy)->viewAny($student));
    }

    public function test_admin_can_view_announcement(): void
    {
        // No.4 管理者がお知らせを閲覧
        $admin = User::factory()->admin()->create();
        $announcement = Announcement::factory()->create();

        $this->assertTrue((new AnnouncementPolicy)->view($admin, $announcement));
    }

    public function test_coach_cannot_view_announcement(): void
    {
        // No.5 コーチがお知らせを閲覧
        $coach = User::factory()->coach()->create();
        $announcement = Announcement::factory()->create();

        $this->assertFalse((new AnnouncementPolicy)->view($coach, $announcement));
    }

    public function test_student_cannot_view_announcement(): void
    {
        // No.6 受講生がお知らせを閲覧
        $student = User::factory()->student()->create();
        $announcement = Announcement::factory()->create();

        $this->assertFalse((new AnnouncementPolicy)->view($student, $announcement));
    }

    public function test_admin_can_create_announcement(): void
    {
        // No.7 管理者がお知らせを作成
        $admin = User::factory()->admin()->create();

        $this->assertTrue((new AnnouncementPolicy)->create($admin));
    }

    public function test_coach_cannot_create_announcement(): void
    {
        // No.8 コーチがお知らせを作成
        $coach = User::factory()->coach()->create();

        $this->assertFalse((new AnnouncementPolicy)->create($coach));
    }

    public function test_student_cannot_create_announcement(): void
    {
        // No.9 受講生がお知らせを作成
        $student = User::factory()->student()->create();

        $this->assertFalse((new AnnouncementPolicy)->create($student));
    }
}
