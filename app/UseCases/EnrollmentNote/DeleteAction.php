<?php

declare(strict_types=1);

namespace App\UseCases\EnrollmentNote;

use App\Models\EnrollmentNote;
use Illuminate\Support\Facades\DB;

/**
 * 受講生メモを物理削除するユースケース。
 */
final class DeleteAction
{
    public function __invoke(EnrollmentNote $enrollmentNote): void
    {
        DB::transaction(fn() => $enrollmentNote->delete());
    }
}
