<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Plan;

use App\Enums\PlanStatus;
use App\Exceptions\Plan\PlanNotDeletableException;
use App\Models\Plan;
use App\Models\User;
use App\Models\UserPlanLog;
use App\UseCases\Plan\DestroyAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DestroyActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_deletes_draft_plan_without_users_or_history(): void
    {
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Draft,
        ]);

        (new DestroyAction)($plan);

        $this->assertDatabaseMissing('plans', [
            'id' => $plan->id,
        ]);
    }

    public function test_cannot_delete_draft_plan_linked_to_user(): void
    {
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Draft,
        ]);
        User::factory()->create([
            'plan_id' => $plan->id,
        ]);

        $this->expectException(PlanNotDeletableException::class);

        try {
            (new DestroyAction)($plan);
        } finally {
            $this->assertDatabaseHas('plans', [
                'id' => $plan->id,
            ]);
        }
    }

    public function test_cannot_delete_draft_plan_with_plan_history(): void
    {
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Draft,
        ]);
        UserPlanLog::factory()->create([
            'plan_id' => $plan->id,
        ]);

        try {
            (new DestroyAction)($plan);
            $this->fail('プラン履歴が紐づくプランは削除できないはずです。');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertDatabaseHas('plans', [
                'id' => $plan->id,
            ]);
        }
    }

    public function test_cannot_delete_published_plan(): void
    {
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Published,
        ]);

        $this->expectException(PlanNotDeletableException::class);

        try {
            (new DestroyAction)($plan);
        } finally {
            $this->assertDatabaseHas('plans', [
                'id' => $plan->id,
                'status' => PlanStatus::Published->value,
            ]);
        }
    }

    public function test_cannot_delete_archived_plan(): void
    {
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Archived,
        ]);

        $this->expectException(PlanNotDeletableException::class);

        try {
            (new DestroyAction)($plan);
        } finally {
            $this->assertDatabaseHas('plans', [
                'id' => $plan->id,
                'status' => PlanStatus::Archived->value,
            ]);
        }
    }
}
