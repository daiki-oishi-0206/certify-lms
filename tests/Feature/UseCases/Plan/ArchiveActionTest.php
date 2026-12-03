<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Plan;

use App\Enums\PlanStatus;
use App\Exceptions\Plan\PlanInvalidTransitionException;
use App\Models\Plan;
use App\Models\User;
use App\UseCases\Plan\ArchiveAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArchiveActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_archives_published_plan(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Published,
        ]);

        $result = (new ArchiveAction)($plan, $admin);

        $this->assertSame(PlanStatus::Archived, $result->status);
    }

    public function test_records_admin_as_updater_when_archiving(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Published,
        ]);

        $result = (new ArchiveAction)($plan, $admin);

        $this->assertSame($admin->id, $result->updated_by_user_id);
    }

    public function test_cannot_archive_draft_plan(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Draft,
        ]);

        $this->expectException(PlanInvalidTransitionException::class);

        try {
            (new ArchiveAction)($plan, $admin);
        } finally {
            $this->assertDatabaseHas('plans', [
                'id' => $plan->id,
                'status' => PlanStatus::Draft->value,
            ]);
        }
    }

    public function test_cannot_archive_already_archived_plan(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Archived,
        ]);

        $this->expectException(PlanInvalidTransitionException::class);

        try {
            (new ArchiveAction)($plan, $admin);
        } finally {
            $this->assertDatabaseHas('plans', [
                'id' => $plan->id,
                'status' => PlanStatus::Archived->value,
            ]);
        }
    }
}
