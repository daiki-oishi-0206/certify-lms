<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\UseCases\GoogleCalendar\CallbackAction;
use App\UseCases\GoogleCalendar\RedirectAction;
use App\UseCases\GoogleCalendar\DisconnectAction;
use App\UseCases\GoogleCalendar\ConnectAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GoogleCalendarController extends Controller
{
    /**
     * Google認証画面へ遷移する。
     */
    public function redirect(
        Request $request,
        RedirectAction $action,
    ): RedirectResponse {
        return $action($request);
    }

    /**
     * Google認証後のコールバックを処理する。
     */
    public function callback(
        Request $request,
        CallbackAction $action,
        ConnectAction $connectAction,
    ): RedirectResponse {
        $result = $action($request, $connectAction);

        $messages = [
            'success' => ['success', 'Googleカレンダーを連携しました。'],
            'state_error' => ['error', 'Googleカレンダーの認証に失敗しました。もう一度お試しください。'],
            'canceled' => ['error', 'Googleカレンダーの連携がキャンセルされました。'],
            'code_error' => ['error', 'Googleから認証コードを取得できませんでした。'],
            'auth_error' => ['error', 'Googleカレンダーの認証に失敗しました。'],
            'token_error' => ['error', 'Googleから認証情報を取得できませんでした。'],
            'email_error' => ['error', 'Googleカレンダーのメールアドレスを確認できませんでした。'],
        ];

        [$type, $message] = $messages[$result];

        return redirect()
            ->route('settings.availability.index')
            ->with($type, $message);
    }

    /**
     * Googleアカウント連携を解除する。
     */
    public function destroy(
        Request $request,
        DisconnectAction $action,
    ): RedirectResponse {
        $action($request->user());

        return redirect()
            ->route('settings.availability.index')
            ->with('success', 'Googleカレンダーの連携を解除しました。');
    }
}
