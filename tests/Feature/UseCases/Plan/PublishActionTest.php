<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Plan;

use App\Enums\PlanStatus;
use App\Exceptions\Plan\PlanInvalidTransitionException;
use App\Models\Plan;
use App\Models\User;
use App\UseCases\Plan\PublishAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublishActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_publishes_draft_plan(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Draft,
        ]);

        $result = (new PublishAction)($plan, $admin);

        $this->assertSame(PlanStatus::Published, $result->status);
    }

    public function test_records_admin_as_updater_when_publishing(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Draft,
        ]);

        $result = (new PublishAction)($plan, $admin);

        $this->assertSame($admin->id, $result->updated_by_user_id);
    }

    public function test_cannot_publish_already_published_plan(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Published,
        ]);

        $this->expectException(PlanInvalidTransitionException::class);

        try {
            (new PublishAction)($plan, $admin);
        } finally {
            $this->assertDatabaseHas('plans', [
                'id' => $plan->id,
                'status' => PlanStatus::Published->value,
            ]);
        }
    }

    public function test_cannot_publish_archived_plan(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Archived,
        ]);

        $this->expectException(PlanInvalidTransitionException::class);

        try {
            (new PublishAction)($plan, $admin);
        } finally {
            $this->assertDatabaseHas('plans', [
                'id' => $plan->id,
                'status' => PlanStatus::Archived->value,
            ]);
        }
    }
}
