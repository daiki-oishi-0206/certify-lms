<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\EnrollmentNote;

use App\Models\Certification;
use App\Models\CertificationCoachAssignment;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreRequestTest extends TestCase
{
    use RefreshDatabase;

    private function createAssignedEnrollment(): array
    {
        $admin = User::factory()->admin()->create();
        $coach = User::factory()->coach()->inProgress()->create();
        $student = User::factory()->student()->inProgress()->create();
        $certification = Certification::factory()->published()->create();

        CertificationCoachAssignment::create([
            'id' => (string) Str::ulid(),
            'certification_id' => $certification->id,
            'user_id' => $coach->id,
            'assigned_by_user_id' => $admin->id,
            'assigned_at' => now(),
        ]);

        $enrollment = Enrollment::factory()
            ->for($student)
            ->for($certification)
            ->create();

        return [$coach, $enrollment];
    }

    // No.1 コーチがメモを正常に登録
    public function test_validation_passes_with_valid_input(): void
    {
        // Arrange
        [$coach, $enrollment] = $this->createAssignedEnrollment();
        $payload = ['body' => str_repeat('a', 2000)];

        // Act
        $response = $this->actingAs($coach)
            ->post(route('enrollments.notes.store', $enrollment), $payload);

        // Assert
        $response->assertRedirect();

        $this->assertDatabaseHas('enrollment_notes', [
            'enrollment_id' => $enrollment->id,
            'author_id' => $coach->id,
            'body' => $payload['body'],
        ]);
    }

    // No.2 メモ本文が未入力
    public function test_validation_fails_when_body_is_missing(): void
    {
        // Arrange
        [$coach, $enrollment] = $this->createAssignedEnrollment();

        // Act
        $response = $this->actingAs($coach)
            ->postJson(route('enrollments.notes.store', $enrollment), []);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);
    }

    // No.3 メモ本文が2000文字を超過
    public function test_validation_fails_when_body_exceeds_max_length(): void
    {
        // Arrange
        [$coach, $enrollment] = $this->createAssignedEnrollment();
        $payload = ['body' => str_repeat('a', 2001)];

        // Act
        $response = $this->actingAs($coach)
            ->postJson(route('enrollments.notes.store', $enrollment), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);
    }
}
