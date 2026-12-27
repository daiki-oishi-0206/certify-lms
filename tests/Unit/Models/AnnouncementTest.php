<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Enums\AnnouncementTargetType;
use App\Models\Announcement;
use App\Models\Certification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    // No.1 Announcementモデルの正常動作
    public function test_announcement_can_be_created_and_persisted(): void
    {
        $announcement = $this->createAnnouncement();

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'title' => 'テストお知らせ',
            'body' => 'テスト本文',
            'target_type' => AnnouncementTargetType::AllStudents->value,
        ]);
    }

    // No.2 createdByリレーションの正常動作
    public function test_created_by_relationship_returns_the_author(): void
    {
        $admin = User::factory()->admin()->create();
        $announcement = $this->createAnnouncement([
            'created_by_user_id' => $admin->id,
        ]);

        $this->assertTrue($announcement->createdBy->is($admin));
    }

    // No.3 targetCertificationリレーションの正常動作
    public function test_target_certification_relationship_returns_the_certification(): void
    {
        $certification = Certification::factory()->published()->create();

        $announcement = $this->createAnnouncement([
            'target_type' => AnnouncementTargetType::Certification->value,
            'target_certification_id' => $certification->id,
        ]);

        $this->assertTrue($announcement->targetCertification->is($certification));
    }

    // No.4 targetUserリレーションの正常動作
    public function test_target_user_relationship_returns_the_user(): void
    {
        $student = User::factory()->student()->create();

        $announcement = $this->createAnnouncement([
            'target_type' => AnnouncementTargetType::User->value,
            'target_user_id' => $student->id,
        ]);

        $this->assertTrue($announcement->targetUser->is($student));
    }

    // No.5 target_typeのEnumキャスト
    public function test_target_type_is_cast_to_announcement_target_type(): void
    {
        $announcement = $this->createAnnouncement();

        $announcement = $announcement->fresh();

        $this->assertInstanceOf(
            AnnouncementTargetType::class,
            $announcement->target_type,
        );
        $this->assertSame(
            AnnouncementTargetType::AllStudents,
            $announcement->target_type,
        );
    }

    // No.6 dispatched_countの整数キャスト
    public function test_dispatched_count_is_cast_to_integer(): void
    {
        $announcement = $this->createAnnouncement([
            'dispatched_count' => 5,
        ]);

        $announcement = $announcement->fresh();

        $this->assertIsInt($announcement->dispatched_count);
        $this->assertSame(5, $announcement->dispatched_count);
    }

    // No.7 dispatched_atの日時キャスト
    public function test_dispatched_at_is_cast_to_datetime(): void
    {
        $announcement = $this->createAnnouncement();

        $announcement = $announcement->fresh();

        $this->assertInstanceOf(Carbon::class, $announcement->dispatched_at);
    }

    private function createAnnouncement(array $attributes = []): Announcement
    {
        $admin = User::factory()->admin()->create();

        return Announcement::query()->create(array_merge([
            'created_by_user_id' => $admin->id,
            'title' => 'テストお知らせ',
            'body' => 'テスト本文',
            'target_type' => AnnouncementTargetType::AllStudents->value,
            'dispatched_count' => 0,
            'dispatched_at' => now(),
        ], $attributes));
    }
}
