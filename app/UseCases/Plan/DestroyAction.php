<?php

declare(strict_types=1);

namespace App\UseCases\Plan;

use App\Enums\PlanStatus;
use App\Exceptions\Plan\PlanNotDeletableException;
use App\Models\Plan;
use Illuminate\Support\Facades\DB;

/**
 * プランマスタを削除するユースケース。
 * 下書き状態かつ受講者が紐づいていないプランのみ削除可能。
 */
final class DestroyAction
{
    /**
     * @throws PlanNotDeletableException 削除条件を満たさないプランは削除不可
     */
    public function __invoke(Plan $plan): void
    {
        if ($plan->status !== PlanStatus::Draft) {
            throw PlanNotDeletableException::forNotDraft();
        }

        if ($plan->users()->exists()) {
            throw PlanNotDeletableException::forHasUsers();
        }

        DB::transaction(fn() => $plan->delete());
    }
}
