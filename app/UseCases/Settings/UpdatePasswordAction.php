<?php

declare(strict_types=1);

namespace App\UseCases\Settings;

use App\Models\User;

class UpdatePasswordAction
{
    /**
     * パスワードを更新する。
     */
    public function __invoke(User $user, string $password): void
    {
        $user->forceFill([
            'password' => $password,
        ])->save();
    }
}
