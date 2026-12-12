<?php

declare(strict_types=1);

namespace App\UseCases\Settings;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DestroyAvatarAction
{
    /**
     * アバター画像を削除する。
     */
    public function __invoke(User $user): void
    {
        $avatarUrl = $user->avatar_url;

        DB::transaction(function () use ($user): void {
            $user->forceFill([
                'avatar_url' => null,
            ])->save();
        });

        if ($avatarUrl !== null) {
            $path = parse_url($avatarUrl, PHP_URL_PATH);
            $path = ltrim(str_replace('/storage/', '', $path ?? ''), '/');

            if ($path !== '' && str_starts_with($path, 'avatars/')) {
                Storage::disk('public')->delete($path);
            }
        }
    }
}
