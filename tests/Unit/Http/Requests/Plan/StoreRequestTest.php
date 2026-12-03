<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\Plan;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(): array
    {
        return [
            'name' => 'ベーシックプラン',
            'description' => 'ベーシックプランの説明',
            'duration_days' => 30,
            'default_meeting_quota' => 4,
            'sort_order' => 1,
        ];
    }

    public function test_validation_passes_with_valid_input(): void
    {
        // Arrange
        $admin = User::factory()->admin()->create();

        // Act
        $response = $this->actingAs($admin)
            ->post(route('admin.plans.store'), $this->validPayload());

        // Assert
        $response->assertRedirect();

        $this->assertDatabaseHas('plans', [
            'name' => 'ベーシックプラン',
            'duration_days' => 30,
            'default_meeting_quota' => 4,
            'sort_order' => 1,
        ]);
    }

    public function test_validation_fails_when_required_fields_are_missing(): void
    {
        // Arrange
        $admin = User::factory()->admin()->create();
        $payload = $this->validPayload();

        unset(
            $payload['name'],
            $payload['duration_days'],
            $payload['default_meeting_quota'],
        );

        // Act
        $response = $this->actingAs($admin)
            ->postJson(route('admin.plans.store'), $payload);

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
        $payload = $this->validPayload();
        $payload['name'] = str_repeat('a', 101);
        $payload['description'] = str_repeat('a', 2001);

        // Act
        $response = $this->actingAs($admin)
            ->postJson(route('admin.plans.store'), $payload);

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
        $payload = $this->validPayload();
        $payload['duration_days'] = 0;
        $payload['default_meeting_quota'] = -1;

        // Act
        $response = $this->actingAs($admin)
            ->postJson(route('admin.plans.store'), $payload);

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
        $payload = $this->validPayload();
        $payload['duration_days'] = 3651;
        $payload['default_meeting_quota'] = 1001;

        // Act
        $response = $this->actingAs($admin)
            ->postJson(route('admin.plans.store'), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'duration_days',
                'default_meeting_quota',
            ]);
    }
}
