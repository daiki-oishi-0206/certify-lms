<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Plan;

use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_store_plan(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.plans.store'), [
            'name' => 'テストプラン',
            'description' => 'テスト用のプラン',
            'duration_days' => 90,
            'default_meeting_quota' => 3,
            'sort_order' => 1,
        ]);

        $plan = Plan::query()->firstOrFail();

        $response->assertRedirect(route('admin.plans.show', $plan));
        $response->assertSessionHas('success', 'プランを作成しました。');

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'name' => 'テストプラン',
            'description' => 'テスト用のプラン',
            'duration_days' => 90,
            'default_meeting_quota' => 3,
            'status' => PlanStatus::Draft->value,
            'sort_order' => 1,
            'created_by_user_id' => $admin->id,
            'updated_by_user_id' => $admin->id,
        ]);
    }

    public function test_store_requires_name_duration_days_and_default_meeting_quota(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.plans.store'), [
            'description' => 'テスト用のプラン',
            'sort_order' => 1,
        ]);

        $response->assertSessionHasErrors([
            'name',
            'duration_days',
            'default_meeting_quota',
        ]);

        $this->assertDatabaseCount('plans', 0);
    }

    public function test_coach_cannot_store_plan(): void
    {
        $coach = User::factory()->coach()->create();

        $response = $this->actingAs($coach)->post(route('admin.plans.store'), [
            'name' => 'テストプラン',
            'duration_days' => 90,
            'default_meeting_quota' => 3,
        ]);

        $response->assertForbidden();

        $this->assertDatabaseCount('plans', 0);
    }

    public function test_student_cannot_store_plan(): void
    {
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)->post(route('admin.plans.store'), [
            'name' => 'テストプラン',
            'duration_days' => 90,
            'default_meeting_quota' => 3,
        ]);

        $response->assertForbidden();

        $this->assertDatabaseCount('plans', 0);
    }

    public function test_admin_can_view_plan_index(): void
    {
        $admin = User::factory()->admin()->create();
        Plan::factory()->count(2)->create();

        $response = $this->actingAs($admin)->get(route('admin.plans.index'));

        $response->assertOk();
        $response->assertViewIs('plan.management.index');
        $response->assertViewHas('plans');
    }

    public function test_can_search_plans_by_name(): void
    {
        $admin = User::factory()->admin()->create();

        $matchedPlan = Plan::factory()->create([
            'name' => 'Laravel基礎プラン',
        ]);

        Plan::factory()->create([
            'name' => 'PHP応用プラン',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.plans.index', [
            'keyword' => 'Laravel',
        ]));

        $response->assertOk();
        $response->assertViewHas('plans', function ($plans) use ($matchedPlan) {
            return $plans->total() === 1
                && $plans->contains('id', $matchedPlan->id);
        });
    }

    public function test_can_search_plans_by_description(): void
    {
        $admin = User::factory()->admin()->create();

        $matchedPlan = Plan::factory()->create([
            'description' => 'Laravelの基礎を学習するプラン',
        ]);

        Plan::factory()->create([
            'description' => 'PHPの応用を学習するプラン',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.plans.index', [
            'keyword' => 'Laravel',
        ]));

        $response->assertOk();
        $response->assertViewHas('plans', function ($plans) use ($matchedPlan) {
            return $plans->total() === 1
                && $plans->contains('id', $matchedPlan->id);
        });
    }

    public function test_can_filter_plans_by_status(): void
    {
        $admin = User::factory()->admin()->create();

        $publishedPlan = Plan::factory()->create([
            'status' => PlanStatus::Published,
        ]);

        Plan::factory()->create([
            'status' => PlanStatus::Draft,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.plans.index', [
            'status' => PlanStatus::Published->value,
        ]));

        $response->assertOk();
        $response->assertViewHas('plans', function ($plans) use ($publishedPlan) {
            return $plans->total() === 1
                && $plans->contains('id', $publishedPlan->id);
        });
    }

    public function test_plan_index_is_paginated(): void
    {
        $admin = User::factory()->admin()->create();
        Plan::factory()->count(22)->create();

        $response = $this->actingAs($admin)->get(route('admin.plans.index'));

        $response->assertOk();
        $response->assertViewHas('plans', function ($plans) {
            return $plans->total() === 22
                && $plans->perPage() === 20
                && $plans->count() === 20;
        });
    }

    public function test_coach_cannot_view_plan_index(): void
    {
        $coach = User::factory()->coach()->create();

        $response = $this->actingAs($coach)->get(route('admin.plans.index'));

        $response->assertForbidden();
    }

    public function test_student_cannot_view_plan_index(): void
    {
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)->get(route('admin.plans.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_update_plan(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create([
            'name' => '更新前プラン',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.plans.update', $plan), [
            'name' => '更新後プラン',
            'description' => '更新後の説明',
            'duration_days' => 180,
            'default_meeting_quota' => 5,
            'sort_order' => 2,
        ]);

        $response->assertRedirect(route('admin.plans.show', $plan));
        $response->assertSessionHas('success', 'プランを更新しました。');

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'name' => '更新後プラン',
            'description' => '更新後の説明',
            'duration_days' => 180,
            'default_meeting_quota' => 5,
            'sort_order' => 2,
            'updated_by_user_id' => $admin->id,
        ]);
    }

    public function test_update_does_not_change_plan_status(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Draft,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.plans.update', $plan), [
            'name' => '更新後プラン',
            'duration_days' => 180,
            'default_meeting_quota' => 5,
            'status' => PlanStatus::Published->value,
        ]);

        $response->assertRedirect(route('admin.plans.show', $plan));

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'name' => '更新後プラン',
            'status' => PlanStatus::Draft->value,
        ]);
    }

    public function test_coach_cannot_update_plan(): void
    {
        $coach = User::factory()->coach()->create();
        $plan = Plan::factory()->create();

        $response = $this->actingAs($coach)->put(route('admin.plans.update', $plan), [
            'name' => '更新後プラン',
            'duration_days' => 180,
            'default_meeting_quota' => 5,
        ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'name' => $plan->name,
        ]);
    }

    public function test_student_cannot_update_plan(): void
    {
        $student = User::factory()->student()->create();
        $plan = Plan::factory()->create();

        $response = $this->actingAs($student)->put(route('admin.plans.update', $plan), [
            'name' => '更新後プラン',
            'duration_days' => 180,
            'default_meeting_quota' => 5,
        ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'name' => $plan->name,
        ]);
    }

    public function test_admin_can_delete_draft_plan(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Draft,
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.plans.destroy', $plan));

        $response->assertRedirect(route('admin.plans.index'));
        $response->assertSessionHas('success', 'プランを削除しました。');

        $this->assertDatabaseMissing('plans', [
            'id' => $plan->id,
        ]);
    }

    public function test_admin_cannot_delete_plan_linked_to_student(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();
        $plan = Plan::factory()->create([
            'status' => PlanStatus::Draft,
        ]);

        $student->update([
            'plan_id' => $plan->id,
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.plans.destroy', $plan));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
        ]);
    }

    public function test_coach_cannot_delete_plan(): void
    {
        $coach = User::factory()->coach()->create();
        $plan = Plan::factory()->create();

        $response = $this->actingAs($coach)->delete(route('admin.plans.destroy', $plan));

        $response->assertForbidden();

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
        ]);
    }

    public function test_student_cannot_delete_plan(): void
    {
        $student = User::factory()->student()->create();
        $plan = Plan::factory()->create();

        $response = $this->actingAs($student)->delete(route('admin.plans.destroy', $plan));

        $response->assertForbidden();

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
        ]);
    }
}
