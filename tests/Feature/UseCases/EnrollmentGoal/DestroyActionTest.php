<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\EnrollmentGoal;

use App\Models\Enrollment;
use App\Models\EnrollmentGoal;
use App\Models\User;
use App\UseCases\EnrollmentGoal\DestroyAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 個人学習目標の削除 Action を検証する Feature テスト。
 */
class DestroyActionTest extends TestCase
{
    use RefreshDatabase;

    // No.5 学習目標の削除
    public function test_successfully_deletes_enrollment_goal(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->learning()->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();

        // Act
        app(DestroyAction::class)($goal);

        // Assert
        $this->assertDatabaseMissing('enrollment_goals', [
            'id' => $goal->id,
        ]);
    }
}


