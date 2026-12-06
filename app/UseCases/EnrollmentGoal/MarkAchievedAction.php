<?php

declare(strict_types=1);

namespace App\UseCases\EnrollmentGoal;

use App\Models\EnrollmentGoal;

/**
 * 個人学習目標を達成済みにする Action。
 *
 * achieved_at に達成日時を記録する。
 */
final class MarkAchievedAction
{
    public function __invoke(EnrollmentGoal $enrollmentGoal): EnrollmentGoal
    {
        $enrollmentGoal->update([
            'achieved_at' => now(),
        ]);

        return $enrollmentGoal->refresh();
    }
}
