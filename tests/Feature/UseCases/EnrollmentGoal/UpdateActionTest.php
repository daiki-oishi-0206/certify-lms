<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\EnrollmentGoal;

use App\Models\Enrollment;
use App\Models\EnrollmentGoal;
use App\Models\User;
use App\UseCases\EnrollmentGoal\UpdateAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 個人学習目標の更新 Action を検証する Feature テスト。
 */
class UpdateActionTest extends TestCase
{
    use RefreshDatabase;

    // No.3 学習目標の更新
    public function test_successfully_updates_enrollment_goal(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->learning()->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();

        // Act
        $updatedGoal = app(UpdateAction::class)($goal, [
            'title' => '更新後の学習目標',
            'target_date' => '2027-04-30',
            'description' => '更新後の学習内容',
        ]);

        // Assert
        $this->assertSame($goal->id, $updatedGoal->id);
        $this->assertSame('更新後の学習目標', $updatedGoal->title);
        $this->assertDatabaseHas('enrollment_goals', [
            'id' => $goal->id,
            'title' => '更新後の学習目標',
            'target_date' => '2027-04-30',
            'description' => '更新後の学習内容',
        ]);
    }

    // No.4 達成状態を維持して更新
    public function test_preserves_achieved_at_when_updating_enrollment_goal(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->learning()->create();
        $achievedAt = now()->subDay();

        $goal = EnrollmentGoal::factory()
            ->for($enrollment)
            ->achieved()
            ->create([
                'achieved_at' => $achievedAt,
            ]);

        // Act
        $updatedGoal = app(UpdateAction::class)($goal, [
            'title' => '更新後の学習目標',
            'target_date' => null,
            'description' => null,
        ]);

        // Assert
        $this->assertSame('更新後の学習目標', $updatedGoal->title);
        $this->assertSame(
            $achievedAt->format('Y-m-d H:i:s'),
            $updatedGoal->achieved_at->format('Y-m-d H:i:s'),
        );
        $this->assertDatabaseHas('enrollment_goals', [
            'id' => $goal->id,
            'title' => '更新後の学習目標',
            'achieved_at' => $achievedAt->toDateTimeString(),
        ]);
    }
}
