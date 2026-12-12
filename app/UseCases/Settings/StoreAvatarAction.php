<?php

declare(strict_types=1);

namespace App\UseCases\Settings;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class StoreAvatarAction
{
    /**
     * アバター画像を保存する。
     */
    public function __invoke(User $user, UploadedFile $avatar): void
    {
        // 現在登録されているアバターURLを退避する
        $oldAvatarUrl = $user->avatar_url;

        $path = 'avatars/' . Str::ulid() . '.' . $avatar->extension();

        try {
            DB::transaction(function () use ($user, $avatar, $path): void {
                // 新しい画像をStorageに保存する
                $avatar->storeAs('avatars', basename($path), 'public');

                // DBのアバターURLを新しい画像のURLに更新する
                $user->forceFill([
                    'avatar_url' => Storage::disk('public')->url($path),
                ])->save();
            });
        } catch (Throwable $e) {
            // DB更新に失敗した場合、新しく保存した画像を削除する
            Storage::disk('public')->delete($path);

            throw $e;
        }

        // DB更新が成功した後、古い画像をStorageから削除する
        if ($oldAvatarUrl !== null) {
            $oldPath = parse_url($oldAvatarUrl, PHP_URL_PATH);
            $oldPath = ltrim(str_replace('/storage/', '', $oldPath ?? ''), '/');

            if ($oldPath !== '' && str_starts_with($oldPath, 'avatars/')) {
                Storage::disk('public')->delete($oldPath);
            }
        }
    }
}
