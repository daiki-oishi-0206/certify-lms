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
use Illuminate\Support\Facades\URL;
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

    public function show(DatabaseNotification $notification): View
    {
        $this->authorize('view', $notification);

        return view('notifications.show', [
            'notification' => $notification,
        ]);
    }

    public function markAsRead(
        DatabaseNotification $notification,
        MarkAsReadAction $action,
    ): RedirectResponse {
        $this->authorize('markAsRead', $notification);

        $url = $notification->data['action_url'] ?? null;

        $action($notification);

        // アプリ内のURLであることを確認してから遷移する
        if (
            is_string($url)
            && filter_var($url, FILTER_VALIDATE_URL)
            && parse_url($url, PHP_URL_HOST) === parse_url(config('app.url'), PHP_URL_HOST)
        ) {
            return redirect()->to($url);
        }

        return redirect()->route('notifications.show', [
            'notification' => $notification,
        ]);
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
