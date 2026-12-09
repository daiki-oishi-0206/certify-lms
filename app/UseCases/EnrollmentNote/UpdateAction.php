<?php

declare(strict_types=1);

namespace App\UseCases\EnrollmentNote;

use App\Models\EnrollmentNote;
use Illuminate\Support\Facades\DB;

/**
 * 受講生メモを更新するユースケース。
 */
final class UpdateAction
{
    /**
     * @param array{body: string} $validated
     */
    public function __invoke(
        EnrollmentNote $enrollmentNote,
        array $validated,
    ): EnrollmentNote {
        return DB::transaction(function () use ($enrollmentNote, $validated) {
            $enrollmentNote->update([
                'body' => $validated['body'],
            ]);

            return $enrollmentNote->fresh();
        });
    }
}
