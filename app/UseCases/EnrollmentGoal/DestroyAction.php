<?php

declare(strict_types=1);

namespace App\UseCases\EnrollmentGoal;

use App\Models\EnrollmentGoal;

/**
 * 個人学習目標の削除 Action。
 *
 * 目標は物理削除とし、削除履歴は保持しない。
 */
final class DestroyAction
{
    public function __invoke(EnrollmentGoal $enrollmentGoal): void
    {
        $enrollmentGoal->delete();
    }
}
