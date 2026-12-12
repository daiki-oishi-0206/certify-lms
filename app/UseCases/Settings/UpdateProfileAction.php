<?php

declare(strict_types=1);

namespace App\UseCases\Settings;

use App\Models\User;

class UpdateProfileAction
{
    /**
     * プロフィールを更新する。
     *
     * @param array{
     *     name: string,
     *     bio: string|null,
     *     meeting_url?: string|null
     * } $attributes
     */
    public function __invoke(User $user, array $attributes): void
    {
        $user->forceFill($attributes)->save();
    }
}
