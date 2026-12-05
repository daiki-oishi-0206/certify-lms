<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\EnrollmentGoal;

use App\Models\Enrollment;
use App\Models\EnrollmentGoal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(): array
    {
        return [
            'title' => '更新後の学習目標',
            'target_date' => now()->toDateString(),
            'description' => '更新後の学習内容',
        ];
    }

    // No.8 正常な入力
    public function test_validation_passes_with_valid_input(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();

        // Act
        $response = $this->actingAs($student)
            ->patch(route('enrollment-goals.update', $goal), $this->validPayload());

        // Assert
        $response->assertRedirect();

        $this->assertDatabaseHas('enrollment_goals', [
            'id' => $goal->id,
            'title' => '更新後の学習目標',
            'description' => '更新後の学習内容',
        ]);
    }

    // No.9 任意項目を未入力
    public function test_validation_passes_when_optional_fields_are_missing(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $payload = [
            'title' => '更新後の学習目標',
        ];

        // Act
        $response = $this->actingAs($student)
            ->patchJson(route('enrollment-goals.update', $goal), $payload);

        // Assert
        $response->assertRedirect();

        $this->assertDatabaseHas('enrollment_goals', [
            'id' => $goal->id,
            'title' => '更新後の学習目標',
            'target_date' => null,
            'description' => null,
        ]);
    }

    // No.10 必須項目が未入力
    public function test_validation_fails_when_required_fields_are_missing(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $payload = $this->validPayload();

        unset($payload['title']);

        // Act
        $response = $this->actingAs($student)
            ->patchJson(route('enrollment-goals.update', $goal), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);
    }

    // No.11 タイトルが文字数上限超過
    public function test_validation_fails_when_title_exceeds_max_length(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $payload = $this->validPayload();
        $payload['title'] = str_repeat('a', 101);

        // Act
        $response = $this->actingAs($student)
            ->patchJson(route('enrollment-goals.update', $goal), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);
    }

    // No.12 目標日が不正な日付形式
    public function test_validation_fails_when_target_date_has_invalid_format(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $payload = $this->validPayload();
        $payload['target_date'] = 'invalid-date';

        // Act
        $response = $this->actingAs($student)
            ->patchJson(route('enrollment-goals.update', $goal), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['target_date']);
    }

    // No.13 目標日に過去の日付を指定
    public function test_validation_fails_when_target_date_is_in_the_past(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $payload = $this->validPayload();
        $payload['target_date'] = now()->subDay()->toDateString();

        // Act
        $response = $this->actingAs($student)
            ->patchJson(route('enrollment-goals.update', $goal), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['target_date']);
    }

    // No.14 詳細が文字数上限超過
    public function test_validation_fails_when_description_exceeds_max_length(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();
        $payload = $this->validPayload();
        $payload['description'] = str_repeat('a', 1001);

        // Act
        $response = $this->actingAs($student)
            ->patchJson(route('enrollment-goals.update', $goal), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['description']);
    }
}
