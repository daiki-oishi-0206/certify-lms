<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Announcement;

use App\Models\Announcement;
use App\Models\Certification;
use App\Models\User;
use App\UseCases\Announcement\IndexAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndexActionTest extends TestCase
{
    use RefreshDatabase;

    // No.1 配信日時の降順で一覧取得
    public function test_returns_announcements_in_dispatched_at_descending_order(): void
    {
        $older = Announcement::factory()->create([
            'dispatched_at' => now()->subDay(),
        ]);

        $newer = Announcement::factory()->create([
            'dispatched_at' => now(),
        ]);

        $result = app(IndexAction::class)();

        $this->assertSame(
            [$newer->id, $older->id],
            $result->getCollection()->modelKeys(),
        );
    }

    // No.2 配信日時が同じ場合は作成日時の降順で一覧取得
    public function test_returns_announcements_in_created_at_descending_order_when_dispatched_at_is_same(): void
    {
        $dispatchedAt = now();

        $older = Announcement::factory()->create([
            'dispatched_at' => $dispatchedAt,
            'created_at' => now()->subDay(),
        ]);

        $newer = Announcement::factory()->create([
            'dispatched_at' => $dispatchedAt,
            'created_at' => now(),
        ]);

        $result = app(IndexAction::class)();

        $this->assertSame(
            [$newer->id, $older->id],
            $result->getCollection()->modelKeys(),
        );
    }

    // No.3 関連データを取得
    public function test_loads_announcement_relationships(): void
    {
        $admin = User::factory()->admin()->create();
        $certification = Certification::factory()->create();
        $student = User::factory()->student()->create();

        $announcement = Announcement::factory()->create([
            'created_by_user_id' => $admin->id,
            'target_certification_id' => $certification->id,
            'target_user_id' => $student->id,
        ]);

        $result = app(IndexAction::class)();

        $loadedAnnouncement = $result->firstWhere('id', $announcement->id);

        $this->assertTrue($loadedAnnouncement->relationLoaded('createdBy'));
        $this->assertTrue($loadedAnnouncement->relationLoaded('targetCertification'));
        $this->assertTrue($loadedAnnouncement->relationLoaded('targetUser'));

        $this->assertSame($admin->id, $loadedAnnouncement->createdBy->id);
        $this->assertSame($certification->id, $loadedAnnouncement->targetCertification->id);
        $this->assertSame($student->id, $loadedAnnouncement->targetUser->id);
    }

    // No.4 ページネーション
    public function test_paginates_announcements_with_twenty_per_page(): void
    {
        Announcement::factory()
            ->count(21)
            ->create([
                'dispatched_at' => now(),
            ]);

        $result = app(IndexAction::class)();

        $this->assertSame(20, $result->perPage());
        $this->assertSame(21, $result->total());
        $this->assertCount(20, $result->items());
        $this->assertSame(2, $result->lastPage());
    }

    // No.5 お知らせがない場合の一覧取得
    public function test_returns_empty_paginator_when_no_announcements_exist(): void
    {
        $result = app(IndexAction::class)();

        $this->assertCount(0, $result->items());
        $this->assertSame(0, $result->total());
    }
}
