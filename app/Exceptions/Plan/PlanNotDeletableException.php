<?php

declare(strict_types=1);

namespace App\Exceptions\Plan;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * 削除条件を満たさないプランを削除しようとした際の例外（HTTP 409）。
 */
final class PlanNotDeletableException extends ConflictHttpException
{
    public static function forNotDraft(): self
    {
        return new self(
            '下書き状態のプランのみ削除できます。先に下書きに戻すか、アーカイブを利用してください。'
        );
    }

    public static function forHasUsers(): self
    {
        return new self(
            'このプランは受講者が紐づいているため削除できません。'
        );
    }
}
