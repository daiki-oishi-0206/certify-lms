<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Enrollment;
use App\Models\EnrollmentGoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * EnrollmentGoalモデルの保存・リレーション・Castを検証するUnitテスト。
 */
class EnrollmentGoalTest extends TestCase
{
    use RefreshDatabase;

    // No.1 EnrollmentGoalモデルの正常動作
    public function test_enrollment_goal_can_be_saved_successfully(): void
    {
        // Arrange
        $enrollment = Enrollment::factory()->create();

        // Act
        $goal = EnrollmentGoal::factory()->for($enrollment)->create([
            'title' => 'Laravelの学習を完了する',
            'target_date' => '2026-12-31',
            'description' => 'Laravelの基礎学習を完了する',
            'achieved_at' => null,
        ]);

        // Assert
        $this->assertDatabaseHas('enrollment_goals', [
            'id' => $goal->id,
            'enrollment_id' => $enrollment->id,
            'title' => 'Laravelの学習を完了する',
            'target_date' => '2026-12-31',
            'description' => 'Laravelの基礎学習を完了する',
            'achieved_at' => null,
        ]);
    }

    // No.2 EnrollmentGoalからEnrollmentへのリレーション
    public function test_enrollment_relation_returns_parent_enrollment(): void
    {
        // Arrange
        $enrollment = Enrollment::factory()->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();

        // Act
        $parent = $goal->enrollment;

        // Assert
        $this->assertTrue(
            $parent->is($enrollment),
            'enrollmentGoal->enrollmentは親のEnrollmentを返すはず',
        );
    }

    // No.3 EnrollmentからEnrollmentGoalへのリレーション
    public function test_enrollment_goals_relation_returns_related_goals(): void
    {
        // Arrange
        $enrollment = Enrollment::factory()->create();
        EnrollmentGoal::factory()->count(2)->for($enrollment)->create();

        // Act
        $goals = $enrollment->goals;

        // Assert
        $this->assertCount(
            2,
            $goals,
            'enrollment->goalsは紐づくEnrollmentGoalを取得するはず',
        );

        $this->assertTrue(
            $goals->every(
                fn (EnrollmentGoal $goal): bool => $goal->enrollment_id === $enrollment->id,
            ),
        );
    }

    // No.4 target_dateのCast
    public function test_target_date_cast_returns_carbon_date(): void
    {
        // Arrange
        $goal = EnrollmentGoal::factory()->create([
            'target_date' => '2026-12-31',
        ]);

        // Act
        $fresh = $goal->fresh();

        // Assert
        $this->assertInstanceOf(Carbon::class, $fresh->target_date);
        $this->assertSame('2026-12-31', $fresh->target_date->toDateString());
    }

    // No.5 achieved_atのCast
    public function test_achieved_at_cast_returns_carbon_datetime(): void
    {
        // Arrange
        $goal = EnrollmentGoal::factory()->achieved()->create();

        // Act
        $fresh = $goal->fresh();

        // Assert
        $this->assertInstanceOf(Carbon::class, $fresh->achieved_at);
    }
}