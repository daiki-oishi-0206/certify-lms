<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Plan;

use App\Enums\PlanStatus;
use App\Exceptions\Plan\PlanInvalidTransitionException;
use App\Models\Plan;
use App\Models\User;
use App\UseCases\Plan\UnarchiveAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnarchiveActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_unarchives_archived_plan_to_draft(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Archived,
        ]);

        $result = (new UnarchiveAction)($plan, $admin);

        $this->assertSame(PlanStatus::Draft, $result->status);
    }

    public function test_records_admin_as_updater_when_unarchiving(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Archived,
        ]);

        $result = (new UnarchiveAction)($plan, $admin);

        $this->assertSame($admin->id, $result->updated_by_user_id);
    }

    public function test_cannot_unarchive_draft_plan(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Draft,
        ]);

        $this->expectException(PlanInvalidTransitionException::class);

        try {
            (new UnarchiveAction)($plan, $admin);
        } finally {
            $this->assertDatabaseHas('plans', [
                'id' => $plan->id,
                'status' => PlanStatus::Draft->value,
            ]);
        }
    }

    public function test_cannot_unarchive_published_plan(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Published,
        ]);

        $this->expectException(PlanInvalidTransitionException::class);

        try {
            (new UnarchiveAction)($plan, $admin);
        } finally {
            $this->assertDatabaseHas('plans', [
                'id' => $plan->id,
                'status' => PlanStatus::Published->value,
            ]);
        }
    }
}
