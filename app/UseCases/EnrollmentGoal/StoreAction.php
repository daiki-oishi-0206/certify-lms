<?php

declare(strict_types=1);

namespace App\UseCases\EnrollmentGoal;

use App\Models\Enrollment;
use App\Models\EnrollmentGoal;

/**
 * 受講生による個人学習目標の登録 Action。
 *
 * 受講登録に紐づけて個人学習目標を作成する。
 * achieved_at は初期値として NULL（未達成）とする。
 */
final class StoreAction
{
    /**
     * @param array{
     *     title: string,
     *     target_date?: ?string,
     *     description?: ?string
     * } $validated
     */
    public function __invoke(
        Enrollment $enrollment,
        array $validated,
    ): EnrollmentGoal {
        return $enrollment->goals()->create([
            'title' => $validated['title'],
            'target_date' => $validated['target_date'] ?? null,
            'description' => $validated['description'] ?? null,
            'achieved_at' => null,
        ]);
    }
}
