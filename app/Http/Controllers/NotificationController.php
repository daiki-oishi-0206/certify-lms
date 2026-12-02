<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Notification\IndexRequest;
use App\UseCases\Notification\IndexAction;
use App\UseCases\Notification\MarkAllAsReadAction;
use App\UseCases\Notification\MarkAsReadAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(IndexRequest $request, IndexAction $action): View
    {
        $filters = $request->filters();

        $notifications = $action(
            $request->user(),
            $filters,
        );

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $request->user()->unreadNotifications()->count(),
            'tab' => $filters['tab'],
        ]);
    }

    public function markAsRead(
        DatabaseNotification $notification,
        MarkAsReadAction $action,
    ): RedirectResponse {
        $this->authorize('markAsRead', $notification);

        // 遷移先URLを取得
        $url = $notification->data['action_url'] ?? null;

        // 通知を既読にする
        $action($notification);

        // アプリ内の遷移先があれば移動
        if ($url && str_starts_with($url, url('/'))) {
            return redirect($url);
        }

        // 遷移先がなければ通知詳細画面へ
        return redirect()->route('notifications.show', $notification);
    }

    public function markAllAsRead(
        Request $request,
        MarkAllAsReadAction $action,
    ): RedirectResponse {
        $this->authorize('markAllAsRead', DatabaseNotification::class);

        $action($request->user());

        return redirect()
            ->route('notifications.index')
            ->with('success', 'すべての通知を既読にしました。');
    }
}
