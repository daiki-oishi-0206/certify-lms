<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\EnrollmentGoal;

use App\Models\Enrollment;
use App\Models\EnrollmentGoal;
use App\Models\User;
use App\UseCases\EnrollmentGoal\StoreAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 個人学習目標の登録 Action を検証する Feature テスト。
 */
class StoreActionTest extends TestCase
{
    use RefreshDatabase;

    // No.1 学習目標の新規登録
    public function test_successfully_creates_enrollment_goal_with_all_fields(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->learning()->create();

        // Act
        $goal = app(StoreAction::class)($enrollment, [
            'title' => '基本情報技術者試験に合格する',
            'target_date' => '2027-03-31',
            'description' => '毎日1時間学習する',
        ]);

        // Assert
        $this->assertInstanceOf(EnrollmentGoal::class, $goal);
        $this->assertSame($enrollment->id, $goal->enrollment_id);
        $this->assertDatabaseHas('enrollment_goals', [
            'id' => $goal->id,
            'enrollment_id' => $enrollment->id,
            'title' => '基本情報技術者試験に合格する',
            'target_date' => '2027-03-31',
            'description' => '毎日1時間学習する',
            'achieved_at' => null,
        ]);
    }

    // No.2 任意項目を未指定で登録
    public function test_successfully_creates_enrollment_goal_without_optional_fields(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->learning()->create();

        // Act
        $goal = app(StoreAction::class)($enrollment, [
            'title' => '学習習慣を身につける',
        ]);

        // Assert
        $this->assertDatabaseHas('enrollment_goals', [
            'id' => $goal->id,
            'enrollment_id' => $enrollment->id,
            'title' => '学習習慣を身につける',
            'target_date' => null,
            'description' => null,
            'achieved_at' => null,
        ]);
    }
}
