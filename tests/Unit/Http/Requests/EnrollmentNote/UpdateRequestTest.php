<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\EnrollmentNote;

use App\Models\Certification;
use App\Models\CertificationCoachAssignment;
use App\Models\Enrollment;
use App\Models\EnrollmentNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class UpdateRequestTest extends TestCase
{
    use RefreshDatabase;

    private function createAssignedNote(): array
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

        $note = EnrollmentNote::factory()
            ->for($enrollment)
            ->for($coach, 'author')
            ->create();

        return [$coach, $note];
    }

    // No.4 コーチが自分のメモを正常に更新
    public function test_validation_passes_with_valid_input(): void
    {
        // Arrange
        [$coach, $note] = $this->createAssignedNote();
        $payload = ['body' => str_repeat('a', 2000)];

        // Act
        $response = $this->actingAs($coach)
            ->patch(route('enrollment-notes.update', $note), $payload);

        // Assert
        $response->assertRedirect();

        $this->assertDatabaseHas('enrollment_notes', [
            'id' => $note->id,
            'body' => $payload['body'],
        ]);
    }

    // No.5 メモ本文が未入力
    public function test_validation_fails_when_body_is_missing(): void
    {
        // Arrange
        [$coach, $note] = $this->createAssignedNote();

        // Act
        $response = $this->actingAs($coach)
            ->patchJson(route('enrollment-notes.update', $note), []);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);
    }

    // No.6 メモ本文が2000文字を超過
    public function test_validation_fails_when_body_exceeds_max_length(): void
    {
        // Arrange
        [$coach, $note] = $this->createAssignedNote();
        $payload = ['body' => str_repeat('a', 2001)];

        // Act
        $response = $this->actingAs($coach)
            ->patchJson(route('enrollment-notes.update', $note), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);
    }
}
