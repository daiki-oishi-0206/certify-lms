<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Announcement;

use App\Models\Announcement;
use App\Models\Certification;
use App\Models\User;
use App\UseCases\Announcement\ShowAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowActionTest extends TestCase
{
    use RefreshDatabase;

    // No.1 指定したお知らせを取得
    public function test_returns_specified_announcement(): void
    {
        $announcement = Announcement::factory()->create();

        $result = app(ShowAction::class)($announcement);

        $this->assertSame($announcement->id, $result->id);
    }

    // No.2 配信者のリレーションを取得
    public function test_loads_created_by_relationship(): void
    {
        $admin = User::factory()->admin()->create();

        $announcement = Announcement::factory()->create([
            'created_by_user_id' => $admin->id,
        ]);

        $result = app(ShowAction::class)($announcement);

        $this->assertTrue($result->relationLoaded('createdBy'));
        $this->assertSame($admin->id, $result->createdBy->id);
    }

    // No.3 対象資格のリレーションを取得
    public function test_loads_target_certification_relationship(): void
    {
        $certification = Certification::factory()->create();

        $announcement = Announcement::factory()->forCertification()->create([
            'target_certification_id' => $certification->id,
        ]);

        $result = app(ShowAction::class)($announcement);

        $this->assertTrue($result->relationLoaded('targetCertification'));
        $this->assertSame($certification->id, $result->targetCertification->id);
    }

    // No.4 対象受講生のリレーションを取得
    public function test_loads_target_user_relationship(): void
    {
        $student = User::factory()->student()->create();

        $announcement = Announcement::factory()->forUser()->create([
            'target_user_id' => $student->id,
        ]);

        $result = app(ShowAction::class)($announcement);

        $this->assertTrue($result->relationLoaded('targetUser'));
        $this->assertSame($student->id, $result->targetUser->id);
    }
}
