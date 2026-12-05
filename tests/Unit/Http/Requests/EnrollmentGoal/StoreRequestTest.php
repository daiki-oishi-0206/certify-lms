<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\EnrollmentGoal;

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(): array
    {
        return [
            'title' => '基本情報技術者試験に合格する',
            'target_date' => now()->toDateString(),
            'description' => '毎日1時間学習する',
        ];
    }

    // No.1 正常な入力
    public function test_validation_passes_with_valid_input(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->create();

        // Act
        $response = $this->actingAs($student)
            ->post(route('enrollments.goals.store', $enrollment), $this->validPayload());

        // Assert
        $response->assertRedirect();

        $this->assertDatabaseHas('enrollment_goals', [
            'enrollment_id' => $enrollment->id,
            'title' => '基本情報技術者試験に合格する',
            'description' => '毎日1時間学習する',
        ]);
    }

    // No.2 任意項目を未入力
    public function test_validation_passes_when_optional_fields_are_missing(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $payload = [
            'title' => '基本情報技術者試験に合格する',
        ];

        // Act
        $response = $this->actingAs($student)
            ->postJson(route('enrollments.goals.store', $enrollment), $payload);

        // Assert
        $response->assertRedirect();

        $this->assertDatabaseHas('enrollment_goals', [
            'enrollment_id' => $enrollment->id,
            'title' => '基本情報技術者試験に合格する',
            'target_date' => null,
            'description' => null,
        ]);
    }

    // No.3 必須項目が未入力
    public function test_validation_fails_when_required_fields_are_missing(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $payload = $this->validPayload();

        unset($payload['title']);

        // Act
        $response = $this->actingAs($student)
            ->postJson(route('enrollments.goals.store', $enrollment), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);
    }

    // No.4 タイトルが文字数上限超過
    public function test_validation_fails_when_title_exceeds_max_length(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $payload = $this->validPayload();
        $payload['title'] = str_repeat('a', 101);

        // Act
        $response = $this->actingAs($student)
            ->postJson(route('enrollments.goals.store', $enrollment), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);
    }

    // No.5 目標日が不正な日付形式
    public function test_validation_fails_when_target_date_has_invalid_format(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $payload = $this->validPayload();
        $payload['target_date'] = 'invalid-date';

        // Act
        $response = $this->actingAs($student)
            ->postJson(route('enrollments.goals.store', $enrollment), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['target_date']);
    }

    // No.6 目標日に過去の日付を指定
    public function test_validation_fails_when_target_date_is_in_the_past(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $payload = $this->validPayload();
        $payload['target_date'] = now()->subDay()->toDateString();

        // Act
        $response = $this->actingAs($student)
            ->postJson(route('enrollments.goals.store', $enrollment), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['target_date']);
    }

    // No.7 詳細が文字数上限超過
    public function test_validation_fails_when_description_exceeds_max_length(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->create();
        $payload = $this->validPayload();
        $payload['description'] = str_repeat('a', 1001);

        // Act
        $response = $this->actingAs($student)
            ->postJson(route('enrollments.goals.store', $enrollment), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['description']);
    }
}
