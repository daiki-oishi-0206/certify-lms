<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\EnrollmentGoal;

use App\Models\Enrollment;
use App\Models\EnrollmentGoal;
use App\Models\User;
use App\UseCases\EnrollmentGoal\MarkAchievedAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 個人学習目標を達成済みにする Action を検証する Feature テスト。
 */
class MarkAchievedActionTest extends TestCase
{
    use RefreshDatabase;

    // No.6 学習目標を達成済みにする
    public function test_successfully_marks_enrollment_goal_as_achieved(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->learning()->create();
        $goal = EnrollmentGoal::factory()
            ->for($enrollment)
            ->unachieved()
            ->create();

        // Act
        $updatedGoal = app(MarkAchievedAction::class)($goal);

        // Assert
        $this->assertNotNull($updatedGoal->achieved_at);
        $this->assertSame(
            now()->format('Y-m-d H:i:s'),
            $updatedGoal->achieved_at->format('Y-m-d H:i:s'),
        );
        $this->assertNotNull(
            EnrollmentGoal::findOrFail($goal->id)->achieved_at
        );
    }
}
