<?php

declare(strict_types=1);

namespace Tests\Feature\Http\EnrollmentGoal;

use App\Models\Enrollment;
use App\Models\EnrollmentGoal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 受講生向け EnrollmentGoalController の HTTP 統合テスト。
 * 学習目標の登録・編集・削除・達成状態の変更と認可を検証する。
 */
class EnrollmentGoalControllerTest extends TestCase
{
    use RefreshDatabase;

    // No.1 学習目標の登録
    public function test_store_creates_own_enrollment_goal(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->learning()->create();

        // Act
        $response = $this->actingAs($student)->post(
            route('enrollments.goals.store', $enrollment),
            [
                'title' => '基本情報技術者試験に合格する',
                'target_date' => '2027-03-31',
                'description' => '毎日1時間学習する',
            ],
        );

        // Assert
        $response->assertRedirect(route('enrollments.show', $enrollment));
        $response->assertSessionHas('success', '学習目標を追加しました。');

        $this->assertDatabaseHas('enrollment_goals', [
            'enrollment_id' => $enrollment->id,
            'title' => '基本情報技術者試験に合格する',
            'target_date' => '2027-03-31',
            'description' => '毎日1時間学習する',
            'achieved_at' => null,
        ]);
    }

    // No.2 他人のEnrollmentへの登録
    public function test_store_forbids_other_students_enrollment(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();
        $otherEnrollment = Enrollment::factory()
            ->for($otherStudent)
            ->learning()
            ->create();

        // Act
        $response = $this->actingAs($student)->postJson(
            route('enrollments.goals.store', $otherEnrollment),
            [
                'title' => '他人の目標',
            ],
        );

        // Assert
        $response->assertForbidden();

        $this->assertDatabaseMissing('enrollment_goals', [
            'enrollment_id' => $otherEnrollment->id,
            'title' => '他人の目標',
        ]);
    }

    // No.3 学習目標の編集画面表示
    public function test_edit_returns_own_enrollment_goal_edit_view(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->learning()->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();

        // Act
        $response = $this->actingAs($student)->get(
            route('enrollment-goals.edit', $goal),
        );

        // Assert
        $response->assertOk();
        $response->assertViewIs('enrollment-goal.edit');
        $response->assertViewHas('goal', $goal);
    }

    // No.4 他人の学習目標の編集画面表示
    public function test_edit_forbids_other_students_enrollment_goal(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();
        $otherEnrollment = Enrollment::factory()
            ->for($otherStudent)
            ->learning()
            ->create();
        $goal = EnrollmentGoal::factory()->for($otherEnrollment)->create();

        // Act
        $response = $this->actingAs($student)->getJson(
            route('enrollment-goals.edit', $goal),
        );

        // Assert
        $response->assertForbidden();
    }

    // No.5 学習目標の更新
    public function test_update_updates_own_enrollment_goal(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->learning()->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();

        // Act
        $response = $this->actingAs($student)->patch(
            route('enrollment-goals.update', $goal),
            [
                'title' => '更新後の学習目標',
                'target_date' => '2027-04-30',
                'description' => '更新後の学習内容',
            ],
        );

        // Assert
        $response->assertRedirect(route('enrollments.show', $enrollment));
        $response->assertSessionHas('success', '学習目標を更新しました。');

        $this->assertDatabaseHas('enrollment_goals', [
            'id' => $goal->id,
            'title' => '更新後の学習目標',
            'target_date' => '2027-04-30',
            'description' => '更新後の学習内容',
        ]);
    }

    // No.6 他人の学習目標の更新
    public function test_update_forbids_other_students_enrollment_goal(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();
        $otherEnrollment = Enrollment::factory()
            ->for($otherStudent)
            ->learning()
            ->create();
        $goal = EnrollmentGoal::factory()->for($otherEnrollment)->create();

        // Act
        $response = $this->actingAs($student)->patchJson(
            route('enrollment-goals.update', $goal),
            [
                'title' => '不正な更新',
            ],
        );

        // Assert
        $response->assertForbidden();

        $this->assertDatabaseMissing('enrollment_goals', [
            'id' => $goal->id,
            'title' => '不正な更新',
        ]);
    }

    // No.7 学習目標の削除
    public function test_destroy_deletes_own_enrollment_goal(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->learning()->create();
        $goal = EnrollmentGoal::factory()->for($enrollment)->create();

        // Act
        $response = $this->actingAs($student)->delete(
            route('enrollment-goals.destroy', $goal),
        );

        // Assert
        $response->assertRedirect(route('enrollments.show', $enrollment));
        $response->assertSessionHas('success', '学習目標を削除しました。');

        $this->assertDatabaseMissing('enrollment_goals', [
            'id' => $goal->id,
        ]);
    }

    // No.8 他人の学習目標の削除
    public function test_destroy_forbids_other_students_enrollment_goal(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();
        $otherEnrollment = Enrollment::factory()
            ->for($otherStudent)
            ->learning()
            ->create();
        $goal = EnrollmentGoal::factory()->for($otherEnrollment)->create();

        // Act
        $response = $this->actingAs($student)->deleteJson(
            route('enrollment-goals.destroy', $goal),
        );

        // Assert
        $response->assertForbidden();

        $this->assertDatabaseHas('enrollment_goals', [
            'id' => $goal->id,
        ]);
    }

    // No.9 学習目標を達成済みにする
    public function test_mark_achieved_updates_own_enrollment_goal(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->learning()->create();
        $goal = EnrollmentGoal::factory()
            ->for($enrollment)
            ->unachieved()
            ->create();

        // Act
        $response = $this->actingAs($student)->post(
            route('enrollment-goals.markAchieved', $goal),
        );

        // Assert
        $response->assertRedirect(route('enrollments.show', $enrollment));
        $response->assertSessionHas('success', '学習目標を達成済みにしました。');

        $this->assertNotNull($goal->fresh()->achieved_at);
    }

    // No.10 他人の学習目標を達成済みにする
    public function test_mark_achieved_forbids_other_students_enrollment_goal(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();
        $otherEnrollment = Enrollment::factory()
            ->for($otherStudent)
            ->learning()
            ->create();
        $goal = EnrollmentGoal::factory()
            ->for($otherEnrollment)
            ->unachieved()
            ->create();

        // Act
        $response = $this->actingAs($student)->postJson(
            route('enrollment-goals.markAchieved', $goal),
        );

        // Assert
        $response->assertForbidden();
        $this->assertNull($goal->fresh()->achieved_at);
    }

    // No.11 学習目標を未達成に戻す
    public function test_unmark_achieved_updates_own_enrollment_goal(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->learning()->create();
        $goal = EnrollmentGoal::factory()
            ->for($enrollment)
            ->achieved()
            ->create();

        // Act
        $response = $this->actingAs($student)->delete(
            route('enrollment-goals.unmarkAchieved', $goal),
        );

        // Assert
        $response->assertRedirect(route('enrollments.show', $enrollment));
        $response->assertSessionHas('success', '学習目標を未達成に戻しました。');

        $this->assertNull($goal->fresh()->achieved_at);
    }

    // No.12 他人の学習目標を未達成に戻す
    public function test_unmark_achieved_forbids_other_students_enrollment_goal(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();
        $otherEnrollment = Enrollment::factory()
            ->for($otherStudent)
            ->learning()
            ->create();
        $goal = EnrollmentGoal::factory()
            ->for($otherEnrollment)
            ->achieved()
            ->create();

        // Act
        $response = $this->actingAs($student)->deleteJson(
            route('enrollment-goals.unmarkAchieved', $goal),
        );

        // Assert
        $response->assertForbidden();
        $this->assertNotNull($goal->fresh()->achieved_at);
    }
}
