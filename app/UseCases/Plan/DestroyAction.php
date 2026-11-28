<?php

declare(strict_types=1);

namespace App\UseCases\Plan;

use App\Enums\PlanStatus;
use App\Exceptions\Plan\PlanNotDeletableException;
use App\Models\Plan;
use Illuminate\Support\Facades\DB;

/**
 * プランマスタを削除するユースケース。
 * 下書き状態かつ受講生・プラン履歴に紐づいていないプランのみ削除可能。
 */
final class DestroyAction
{
    /**
     * @throws PlanNotDeletableException 削除条件を満たさないプランは削除不可
     */
    public function __invoke(Plan $plan): void
    {
        if (
            $plan->status !== PlanStatus::Draft
            || $plan->users()->exists()
            || $plan->userPlanLogs()->exists()
        ) {
            throw new PlanNotDeletableException;
        }

        DB::transaction(fn() => $plan->delete());
    }
}
