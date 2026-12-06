<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;

/**
 * 通知の認可ルール。
 * 全ロールが自分の通知のみ閲覧・既読化できる。
 */
class NotificationPolicy
{
    /**
     * 通知一覧の閲覧。
     */
    public function viewAny(User $auth): bool
    {
        return true;
    }

    /**
     * 個別通知の閲覧。
     */
    public function view(User $auth, DatabaseNotification $notification): bool
    {
        return $notification->notifiable_type === User::class
            && (string) $notification->notifiable_id === (string) $auth->id;
    }

    /**
     * 個別通知の既読化。
     */
    public function markAsRead(User $auth, DatabaseNotification $notification): bool
    {
        return $this->view($auth, $notification);
    }

    /**
     * 全通知の既読化。
     */
    public function markAllAsRead(User $auth): bool
    {
        return true;
    }
}
