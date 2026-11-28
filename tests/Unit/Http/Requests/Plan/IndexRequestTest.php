<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\Plan;

use App\Enums\PlanStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndexRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_passes_without_search_conditions(): void
    {
        // Arrange
        $admin = User::factory()->admin()->create();

        // Act
        $response = $this->actingAs($admin)
            ->getJson(route('admin.plans.index'));

        // Assert
        $response->assertOk();
    }

    public function test_validation_passes_with_all_search_conditions(): void
    {
        // Arrange
        $admin = User::factory()->admin()->create();

        // Act
        $response = $this->actingAs($admin)
            ->getJson(route('admin.plans.index', [
                'keyword' => 'ベーシック',
                'status' => PlanStatus::Published->value,
                'page' => 1,
            ]));

        // Assert
        $response->assertOk();
    }

    public function test_validation_fails_when_keyword_exceeds_max_length(): void
    {
        // Arrange
        $admin = User::factory()->admin()->create();

        // Act
        $response = $this->actingAs($admin)
            ->getJson(route('admin.plans.index', [
                'keyword' => str_repeat('a', 101),
            ]));

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors('keyword');
    }

    public function test_validation_fails_with_invalid_status(): void
    {
        // Arrange
        $admin = User::factory()->admin()->create();

        // Act
        $response = $this->actingAs($admin)
            ->getJson(route('admin.plans.index', [
                'status' => 'unknown',
            ]));

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_validation_fails_when_page_is_below_minimum(): void
    {
        // Arrange
        $admin = User::factory()->admin()->create();

        // Act
        $response = $this->actingAs($admin)
            ->getJson(route('admin.plans.index', [
                'page' => 0,
            ]));

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors('page');
    }

    public function test_validation_fails_when_page_is_not_integer(): void
    {
        // Arrange
        $admin = User::factory()->admin()->create();

        // Act
        $response = $this->actingAs($admin)
            ->getJson(route('admin.plans.index', [
                'page' => 'abc',
            ]));

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors('page');
    }
}
