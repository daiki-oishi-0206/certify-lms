<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Announcement;

use App\Enums\AnnouncementTargetType;
use App\Models\Certification;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\AdminAnnouncementNotification;
use App\UseCases\Announcement\StoreAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StoreActionTest extends TestCase
{
    use RefreshDatabase;

    // No.1 全受講生への配信
    public function test_sends_announcement_to_all_in_progress_students_only(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();

        $student = User::factory()->student()->inProgress()->create();
        $graduated = User::factory()->student()->graduated()->create();
        $invited = User::factory()->student()->invited()->create();
        $withdrawn = User::factory()->student()->withdrawn()->create();
        $coach = User::factory()->coach()->create();

        $announcement = app(StoreAction::class)($admin, [
            'title' => '全受講生向けのお知らせ',
            'body' => 'お知らせ本文',
            'target_type' => AnnouncementTargetType::AllStudents->value,
        ]);

        Notification::assertSentTo($student, AdminAnnouncementNotification::class);
        Notification::assertNotSentTo($graduated, AdminAnnouncementNotification::class);
        Notification::assertNotSentTo($invited, AdminAnnouncementNotification::class);
        Notification::assertNotSentTo($withdrawn, AdminAnnouncementNotification::class);
        Notification::assertNotSentTo($coach, AdminAnnouncementNotification::class);

        $this->assertSame(1, $announcement->dispatched_count);
    }

    // No.2 資格指定での配信
    public function test_sends_announcement_to_in_progress_students_enrolled_in_specified_certification(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $certification = Certification::factory()->create();
        $otherCertification = Certification::factory()->create();

        $eligibleStudent = User::factory()->student()->inProgress()->create();
        $graduatedStudent = User::factory()->student()->graduated()->create();
        $otherCertificationStudent = User::factory()->student()->inProgress()->create();
        $unenrolledStudent = User::factory()->student()->inProgress()->create();

        Enrollment::factory()->create([
            'user_id' => $eligibleStudent->id,
            'certification_id' => $certification->id,
        ]);

        Enrollment::factory()->create([
            'user_id' => $graduatedStudent->id,
            'certification_id' => $certification->id,
        ]);

        Enrollment::factory()->create([
            'user_id' => $otherCertificationStudent->id,
            'certification_id' => $otherCertification->id,
        ]);

        $announcement = app(StoreAction::class)($admin, [
            'title' => '資格指定のお知らせ',
            'body' => 'お知らせ本文',
            'target_type' => AnnouncementTargetType::Certification->value,
            'target_certification_id' => $certification->id,
        ]);

        Notification::assertSentTo($eligibleStudent, AdminAnnouncementNotification::class);
        Notification::assertNotSentTo($graduatedStudent, AdminAnnouncementNotification::class);
        Notification::assertNotSentTo($otherCertificationStudent, AdminAnnouncementNotification::class);
        Notification::assertNotSentTo($unenrolledStudent, AdminAnnouncementNotification::class);

        $this->assertSame(1, $announcement->dispatched_count);
    }

    // No.3 個人指定での配信
    public function test_sends_announcement_to_specified_student_only(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();

        $announcement = app(StoreAction::class)($admin, [
            'title' => '個人向けのお知らせ',
            'body' => 'お知らせ本文',
            'target_type' => AnnouncementTargetType::User->value,
            'target_user_id' => $student->id,
        ]);

        Notification::assertSentTo($student, AdminAnnouncementNotification::class);
        Notification::assertNotSentTo($otherStudent, AdminAnnouncementNotification::class);

        $this->assertSame(1, $announcement->dispatched_count);
    }

    // No.4 配信対象が0人の場合
    public function test_saves_announcement_when_there_are_no_recipients(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();

        $announcement = app(StoreAction::class)($admin, [
            'title' => '対象者なしのお知らせ',
            'body' => 'お知らせ本文',
            'target_type' => AnnouncementTargetType::AllStudents->value,
        ]);

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'dispatched_count' => 0,
        ]);

        $this->assertNotNull($announcement->dispatched_at);
    }

    // No.5 お知らせ内容と配信履歴の保存
    public function test_saves_announcement_content_and_dispatch_history(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();

        $announcement = app(StoreAction::class)($admin, [
            'title' => 'テストタイトル',
            'body' => 'テスト本文',
            'target_type' => AnnouncementTargetType::AllStudents->value,
        ]);

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'created_by_user_id' => $admin->id,
            'title' => 'テストタイトル',
            'body' => 'テスト本文',
            'target_type' => AnnouncementTargetType::AllStudents->value,
        ]);

        $this->assertNotNull($announcement->dispatched_at);
    }
}
