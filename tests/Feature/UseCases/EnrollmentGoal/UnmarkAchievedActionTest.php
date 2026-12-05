<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\EnrollmentGoal;

use App\Models\Enrollment;
use App\Models\EnrollmentGoal;
use App\Models\User;
use App\UseCases\EnrollmentGoal\UnmarkAchievedAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 個人学習目標を未達成に戻す Action を検証する Feature テスト。
 */
class UnmarkAchievedActionTest extends TestCase
{
    use RefreshDatabase;

    // No.7 学習目標を未達成に戻す
    public function test_successfully_unmarks_enrollment_goal(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->learning()->create();
        $goal = EnrollmentGoal::factory()
            ->for($enrollment)
            ->achieved()
            ->create();

        // Act
        $updatedGoal = app(UnmarkAchievedAction::class)($goal);

        // Assert
        $this->assertNull($updatedGoal->achieved_at);
        $this->assertDatabaseHas('enrollment_goals', [
            'id' => $goal->id,
            'achieved_at' => null,
        ]);
    }
}
