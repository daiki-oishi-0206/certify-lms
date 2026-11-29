<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Plan;

use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\User;
use App\UseCases\Plan\UpdateAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_updates_plan_with_specified_values(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create();

        $validated = [
            'name' => '更新後のプラン',
            'description' => '更新後の説明',
            'duration_days' => 120,
            'default_meeting_quota' => 10,
            'sort_order' => 3,
        ];

        $result = (new UpdateAction)($plan, $admin, $validated);

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'name' => '更新後のプラン',
            'description' => '更新後の説明',
            'duration_days' => 120,
            'default_meeting_quota' => 10,
            'sort_order' => 3,
        ]);
    }

    public function test_sets_description_to_null_when_omitted(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create([
            'description' => '更新前の説明',
        ]);

        $validated = [
            'name' => $plan->name,
            'duration_days' => $plan->duration_days,
            'default_meeting_quota' => $plan->default_meeting_quota,
        ];

        (new UpdateAction)($plan, $admin, $validated);

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'description' => null,
        ]);
    }

    public function test_sort_order_defaults_to_zero_when_omitted(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create([
            'sort_order' => 5,
        ]);

        $validated = [
            'name' => $plan->name,
            'duration_days' => $plan->duration_days,
            'default_meeting_quota' => $plan->default_meeting_quota,
        ];

        (new UpdateAction)($plan, $admin, $validated);

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'sort_order' => 0,
        ]);
    }

    public function test_records_admin_as_updater(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create();

        $validated = [
            'name' => $plan->name,
            'duration_days' => $plan->duration_days,
            'default_meeting_quota' => $plan->default_meeting_quota,
        ];

        $result = (new UpdateAction)($plan, $admin, $validated);

        $this->assertSame($admin->id, $result->updated_by_user_id);
    }

    public function test_does_not_change_plan_status(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Published,
        ]);

        $validated = [
            'name' => '更新後のプラン',
            'duration_days' => 120,
            'default_meeting_quota' => 10,
        ];

        $result = (new UpdateAction)($plan, $admin, $validated);

        $this->assertSame(PlanStatus::Published, $result->status);
    }
}
