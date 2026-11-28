<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\Plan;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(): array
    {
        return [
            'name' => '更新後のプラン',
            'description' => '更新後の説明',
            'duration_days' => 60,
            'default_meeting_quota' => 8,
            'sort_order' => 2,
        ];
    }

    public function test_validation_passes_with_valid_input(): void
    {
        // Arrange
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create([
            'name' => '更新前のプラン',
        ]);

        // Act
        $response = $this->actingAs($admin)
            ->put(route('admin.plans.update', $plan), $this->validPayload());

        // Assert
        $response->assertRedirect();

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'name' => '更新後のプラン',
            'description' => '更新後の説明',
            'duration_days' => 60,
            'default_meeting_quota' => 8,
            'sort_order' => 2,
        ]);
    }

    public function test_validation_fails_when_required_fields_are_missing(): void
    {
        // Arrange
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create();
        $payload = $this->validPayload();

        unset(
            $payload['name'],
            $payload['duration_days'],
            $payload['default_meeting_quota'],
        );

        // Act
        $response = $this->actingAs($admin)
            ->putJson(route('admin.plans.update', $plan), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name',
                'duration_days',
                'default_meeting_quota',
            ]);
    }

    public function test_validation_fails_when_string_fields_exceed_max_length(): void
    {
        // Arrange
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create();
        $payload = $this->validPayload();
        $payload['name'] = str_repeat('a', 101);
        $payload['description'] = str_repeat('a', 2001);

        // Act
        $response = $this->actingAs($admin)
            ->putJson(route('admin.plans.update', $plan), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name',
                'description',
            ]);
    }

    public function test_validation_fails_when_numeric_fields_are_below_minimum(): void
    {
        // Arrange
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create();
        $payload = $this->validPayload();
        $payload['duration_days'] = 0;
        $payload['default_meeting_quota'] = -1;

        // Act
        $response = $this->actingAs($admin)
            ->putJson(route('admin.plans.update', $plan), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'duration_days',
                'default_meeting_quota',
            ]);
    }

    public function test_validation_fails_when_numeric_fields_exceed_maximum(): void
    {
        // Arrange
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create();
        $payload = $this->validPayload();
        $payload['duration_days'] = 3651;
        $payload['default_meeting_quota'] = 1001;

        // Act
        $response = $this->actingAs($admin)
            ->putJson(route('admin.plans.update', $plan), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'duration_days',
                'default_meeting_quota',
            ]);
    }
}
