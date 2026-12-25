<?php

declare(strict_types=1);

namespace App\UseCases\GoogleCalendar;

use Google\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class CallbackAction
{
    public function __invoke(Request $request): RedirectResponse
    {
        // Google認証画面から返されたstateを取得
        $state = $request->input('state');

        // セッションに保存したstateを取得
        $sessionState = $request->session()->pull('google_calendar_oauth_state');

        // stateが一致しない場合は認証を拒否
        if (! is_string($state) || ! is_string($sessionState) || ! hash_equals($sessionState, $state)) {
            return redirect()
                ->route('settings.index')
                ->with('error', 'Googleアカウントの認証に失敗しました。もう一度お試しください。');
        }

        // Google側で認証が拒否された場合
        if ($request->filled('error')) {
            return redirect()
                ->route('settings.index')
                ->with('error', 'Googleアカウントの連携がキャンセルされました。');
        }

        // 認証コードを取得
        $code = $request->input('code');

        if (! is_string($code) || $code === '') {
            return redirect()
                ->route('settings.index')
                ->with('error', 'Googleから認証コードを取得できませんでした。');
        }

        // Google OAuthクライアントを生成
        $client = new Client();

        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));
        $client->setRedirectUri(config('services.google.redirect'));

        try {
            // 認証コードをアクセストークンなどに交換
            $token = $client->fetchAccessTokenWithAuthCode($code);

            // Google API側でエラーが返された場合
            if (isset($token['error'])) {
                Log::error('Google OAuth token exchange failed.', [
                    'error' => $token['error'],
                ]);

                return redirect()
                    ->route('settings.index')
                    ->with('error', 'Googleアカウントの認証に失敗しました。');
            }

            // トークン情報をセッションに一時保存
            $request->session()->put('google_calendar_token', $token);

            return redirect()
                ->route('settings.index')
                ->with('success', 'Googleアカウントの認証に成功しました。');
        } catch (\Throwable $e) {
            Log::error('Google OAuth callback failed.', [
                'message' => $e->getMessage(),
            ]);

            return redirect()
                ->route('settings.index')
                ->with('error', 'Googleアカウントの認証に失敗しました。');
        }
    }
}
