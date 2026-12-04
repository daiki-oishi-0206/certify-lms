<?php

declare(strict_types=1);

namespace App\UseCases\EnrollmentGoal;

use App\Models\EnrollmentGoal;

/**
 * 個人学習目標を未達成に戻す Action。
 *
 * achieved_at を NULL に戻す。
 * 達成履歴は保持しない。
 */
final class UnmarkAchievedAction
{
    public function __invoke(EnrollmentGoal $enrollmentGoal): EnrollmentGoal
    {
        $enrollmentGoal->update([
            'achieved_at' => null,
        ]);

        return $enrollmentGoal->refresh();
    }
}
