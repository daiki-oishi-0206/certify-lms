<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Plan;

use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\User;
use App\UseCases\Plan\StoreAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_plan_with_specified_values(): void
    {
        $admin = User::factory()->create();
        $validated = [
            'name' => 'ベーシックプラン',
            'description' => '資格試験向けプラン',
            'duration_days' => 90,
            'default_meeting_quota' => 5,
            'sort_order' => 2,
        ];

        $result = (new StoreAction)($admin, $validated);

        $this->assertDatabaseHas('plans', [
            'id' => $result->id,
            'name' => 'ベーシックプラン',
            'description' => '資格試験向けプラン',
            'duration_days' => 90,
            'default_meeting_quota' => 5,
            'sort_order' => 2,
        ]);
    }

    public function test_initial_status_is_draft(): void
    {
        $admin = User::factory()->create();
        $validated = [
            'name' => 'ベーシックプラン',
            'duration_days' => 90,
            'default_meeting_quota' => 5,
        ];

        $result = (new StoreAction)($admin, $validated);

        $this->assertSame(PlanStatus::Draft, $result->status);
    }

    public function test_sort_order_defaults_to_zero_when_omitted(): void
    {
        $admin = User::factory()->create();
        $validated = [
            'name' => 'ベーシックプラン',
            'duration_days' => 90,
            'default_meeting_quota' => 5,
        ];

        $result = (new StoreAction)($admin, $validated);

        $this->assertSame(0, $result->sort_order);
    }

    public function test_sets_admin_as_creator_and_updater(): void
    {
        $admin = User::factory()->create();
        $validated = [
            'name' => 'ベーシックプラン',
            'duration_days' => 90,
            'default_meeting_quota' => 5,
        ];

        $result = (new StoreAction)($admin, $validated);

        $this->assertSame($admin->id, $result->created_by_user_id);
        $this->assertSame($admin->id, $result->updated_by_user_id);
    }
}
