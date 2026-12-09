<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * 管理者向けユーザー運用画面の認可ルール。
 *
 * 「他者のプロフィール / ロール変更」動線は本 LMS では提供しないため、`update` / `updateRole` は持たない。
 * メールアドレス変更 / ロール変更は退会 + 新規招待で運用する。
 */
class UserPolicy
{
    public function viewAny(User $auth): bool
    {
        return $auth->role === UserRole::Admin;
    }

    public function view(User $auth, User $target): bool
    {
        return $auth->role === UserRole::Admin;
    }

    public function withdraw(User $auth, User $target): bool
    {
        return $auth->role === UserRole::Admin;
    }

    public function extendCourse(User $auth, User $target): bool
    {
        return $auth->role === UserRole::Admin;
    }

    public function grantMeetingQuota(User $auth, User $target): bool
    {
        return $auth->role === UserRole::Admin;
    }

    /**
     * 本人のプロフィール閲覧。
     */
    public function viewProfile(User $auth, User $target): bool
    {
        return $auth->id === $target->id;
    }

    /**
     * 本人のプロフィール更新。
     */
    public function updateProfile(User $auth, User $target): bool
    {
        return $auth->id === $target->id;
    }

    /**
     * Coach本人の面談URL更新。
     */
    public function updateMeetingUrl(User $auth, User $target): bool
    {
        return $auth->id === $target->id
            && $auth->role === UserRole::Coach;
    }

    /**
     * 本人のアバター登録。
     */
    public function storeAvatar(User $auth, User $target): bool
    {
        return $auth->id === $target->id;
    }

    /**
     * 本人のアバター削除。
     */
    public function deleteAvatar(User $auth, User $target): bool
    {
        return $auth->id === $target->id;
    }

    /**
     * 本人のパスワード変更。
     */
    public function updatePassword(User $auth, User $target): bool
    {
        return $auth->id === $target->id;
    }
}
