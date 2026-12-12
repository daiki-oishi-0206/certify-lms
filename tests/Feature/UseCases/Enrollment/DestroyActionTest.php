<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Enrollment;

use App\Models\Enrollment;
use App\Models\EnrollmentGoal;
use App\Models\EnrollmentNote;
use App\Models\User;
use App\UseCases\Enrollment\DestroyAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Enrollment削除時の個人学習目標の削除処理を検証する Feature テスト。
 */
class DestroyActionTest extends TestCase
{
    use RefreshDatabase;

    // No.8 Enrollment削除時の学習目標削除
    public function test_successfully_deletes_goals_when_enrollment_is_deleted(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()
            ->for($student)
            ->learning()
            ->create();

        $goals = EnrollmentGoal::factory()
            ->count(2)
            ->for($enrollment)
            ->create();

        // Act
        app(DestroyAction::class)($enrollment);

        // Assert
        $this->assertSoftDeleted('enrollments', [
            'id' => $enrollment->id,
        ]);

        foreach ($goals as $goal) {
            $this->assertDatabaseMissing('enrollment_goals', [
                'id' => $goal->id,
            ]);
        }
    }

    // No.9 学習目標がないEnrollmentの削除
    public function test_successfully_deletes_enrollment_without_goals(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()
            ->for($student)
            ->learning()
            ->create();

        // Act
        app(DestroyAction::class)($enrollment);

        // Assert
        $this->assertSoftDeleted('enrollments', [
            'id' => $enrollment->id,
        ]);

        $this->assertDatabaseMissing('enrollment_goals', [
            'enrollment_id' => $enrollment->id,
        ]);
    }

    // No.10 Enrollment削除時のメモ削除
    public function test_successfully_deletes_notes_when_enrollment_is_deleted(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()
            ->for($student)
            ->learning()
            ->create();

        $notes = EnrollmentNote::factory()
            ->count(2)
            ->for($enrollment)
            ->create();

        // Act
        app(DestroyAction::class)($enrollment);

        // Assert
        $this->assertSoftDeleted('enrollments', [
            'id' => $enrollment->id,
        ]);

        foreach ($notes as $note) {
            $this->assertDatabaseMissing('enrollment_notes', [
                'id' => $note->id,
            ]);
        }
    }

    // No.11 メモがないEnrollmentの削除
    public function test_successfully_deletes_enrollment_without_notes(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()
            ->for($student)
            ->learning()
            ->create();

        // Act
        app(DestroyAction::class)($enrollment);

        // Assert
        $this->assertSoftDeleted('enrollments', [
            'id' => $enrollment->id,
        ]);

        $this->assertDatabaseMissing('enrollment_notes', [
            'enrollment_id' => $enrollment->id,
        ]);
    }
}
