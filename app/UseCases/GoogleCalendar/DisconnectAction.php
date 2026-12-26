<?php

declare(strict_types=1);

namespace App\UseCases\GoogleCalendar;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DisconnectAction
{
    /**
     * Googleアカウント連携を解除する。
     */
    public function __invoke(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->googleCredential()->delete();
        });
    }
}
