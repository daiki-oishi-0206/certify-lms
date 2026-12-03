<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Plan;

use App\Enums\PlanStatus;
use App\Models\Plan;
use App\UseCases\Plan\IndexAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndexActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_plans_ordered_by_sort_order(): void
    {
        $third = Plan::factory()->create(['sort_order' => 3]);
        $first = Plan::factory()->create(['sort_order' => 1]);
        $second = Plan::factory()->create(['sort_order' => 2]);

        $result = (new IndexAction)(null, null);
        $plans = $result->items();

        $this->assertTrue($plans[0]->is($first));
        $this->assertTrue($plans[1]->is($second));
        $this->assertTrue($plans[2]->is($third));
    }

    public function test_filters_plans_by_name_keyword(): void
    {
        $matched = Plan::factory()->create(['name' => 'ベーシックプラン']);
        Plan::factory()->create(['name' => 'プレミアムプラン']);

        $result = (new IndexAction)('ベーシック', null);
        $plans = $result->items();

        $this->assertCount(1, $plans);
        $this->assertTrue($plans[0]->is($matched));
    }

    public function test_filters_plans_by_description_keyword(): void
    {
        $matched = Plan::factory()->create([
            'name' => '通常プラン',
            'description' => '資格試験向けベーシックプラン',
        ]);
        Plan::factory()->create([
            'name' => '別のプラン',
            'description' => 'プレミアム向け',
        ]);

        $result = (new IndexAction)('ベーシック', null);
        $plans = $result->items();

        $this->assertCount(1, $plans);
        $this->assertTrue($plans[0]->is($matched));
    }

    public function test_filters_plans_by_status(): void
    {
        $published = Plan::factory()->create([
            'status' => PlanStatus::Published,
        ]);
        Plan::factory()->create([
            'status' => PlanStatus::Draft,
        ]);

        $result = (new IndexAction)(null, PlanStatus::Published);
        $plans = $result->items();

        $this->assertCount(1, $plans);
        $this->assertTrue($plans[0]->is($published));
    }

    public function test_filters_plans_by_keyword_and_status(): void
    {
        $matched = Plan::factory()->create([
            'name' => 'ベーシックプラン',
            'status' => PlanStatus::Published,
        ]);
        Plan::factory()->create([
            'name' => 'ベーシックプラン',
            'status' => PlanStatus::Draft,
        ]);
        Plan::factory()->create([
            'name' => 'プレミアムプラン',
            'status' => PlanStatus::Published,
        ]);

        $result = (new IndexAction)('ベーシック', PlanStatus::Published);
        $plans = $result->items();

        $this->assertCount(1, $plans);
        $this->assertTrue($plans[0]->is($matched));
    }

    public function test_paginates_plans_by_specified_items_per_page(): void
    {
        Plan::factory()->count(5)->create();

        $result = (new IndexAction)(null, null, 2);

        $this->assertSame(5, $result->total());
        $this->assertCount(2, $result->items());
        $this->assertSame(2, $result->perPage());
        $this->assertSame(3, $result->lastPage());
    }
}
