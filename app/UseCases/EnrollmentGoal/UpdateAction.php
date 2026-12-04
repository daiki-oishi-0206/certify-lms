<?php

declare(strict_types=1);

namespace App\UseCases\EnrollmentGoal;

use App\Models\EnrollmentGoal;

/**
 * 個人学習目標の編集 Action。
 *
 * 目標の内容のみ更新する。
 * achieved_at は本 Action では変更しない。
 */
final class UpdateAction
{
    /**
     * @param array{
     *     title: string,
     *     target_date?: ?string,
     *     description?: ?string
     * } $validated
     */
    public function __invoke(
        EnrollmentGoal $enrollmentGoal,
        array $validated,
    ): EnrollmentGoal {
        $enrollmentGoal->update([
            'title' => $validated['title'],
            'target_date' => $validated['target_date'] ?? null,
            'description' => $validated['description'] ?? null,
        ]);

        return $enrollmentGoal->refresh();
    }
}
