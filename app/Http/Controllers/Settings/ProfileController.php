<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreAvatarRequest;
use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Http\Requests\Settings\UpdateProfileRequest;
use App\Models\User;
use App\UseCases\Settings\DestroyAvatarAction;
use App\UseCases\Settings\StoreAvatarAction;
use App\UseCases\Settings\UpdatePasswordAction;
use App\UseCases\Settings\UpdateProfileAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * プロフィール画面を表示する。
     */
    public function show(): View
    {
        return view('settings.profile', [
            'user' => request()->user(),
        ]);
    }

    /**
     * プロフィールを更新する。
     */
    public function update(UpdateProfileRequest $request, UpdateProfileAction $action): RedirectResponse
    {
        $action($request->user(), $request->validated());

        return redirect()
            ->route('settings.profile')
            ->with('success', 'プロフィールを更新しました。');
    }

    /**
     * アバター画像をアップロードする。
     */
    public function storeAvatar(StoreAvatarRequest $request, StoreAvatarAction $action): RedirectResponse
    {
        $action($request->user(), $request->file('avatar'));

        return redirect()
            ->route('settings.profile')
            ->with('success', 'アバター画像を更新しました。');
    }

    /**
     * アバター画像を削除する。
     */
    public function destroyAvatar(DestroyAvatarAction $action): RedirectResponse
    {
        $action(request()->user());

        return redirect()
            ->route('settings.profile')
            ->with('success', 'アバター画像を削除しました。');
    }

    /**
     * パスワードを更新する。
     */
    public function updatePassword(UpdatePasswordRequest $request, UpdatePasswordAction $action): RedirectResponse
    {
        $action(
            $request->user(),
            $request->validated()['password'],
        );

        return redirect()
            ->route('settings.profile')
            ->with('success', 'パスワードを変更しました。');
    }
}
