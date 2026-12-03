<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Plan;

use App\Models\Plan;
use App\Models\User;
use App\UseCases\Plan\ShowAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_specified_plan(): void
    {
        $plan = Plan::factory()->create();

        $result = (new ShowAction)($plan);

        $this->assertTrue($result->is($plan));
    }

    public function test_loads_created_by_user(): void
    {
        $creator = User::factory()->create();
        $plan = Plan::factory()->create([
            'created_by_user_id' => $creator->id,
        ]);

        $result = (new ShowAction)($plan);

        $this->assertTrue($result->relationLoaded('createdBy'));
        $this->assertTrue($result->createdBy?->is($creator) ?? false);
    }

    public function test_loads_updated_by_user(): void
    {
        $updater = User::factory()->create();
        $plan = Plan::factory()->create([
            'updated_by_user_id' => $updater->id,
        ]);

        $result = (new ShowAction)($plan);

        $this->assertTrue($result->relationLoaded('updatedBy'));
        $this->assertTrue($result->updatedBy?->is($updater) ?? false);
    }
}
