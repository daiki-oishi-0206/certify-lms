<?php

declare(strict_types=1);

namespace App\UseCases\GoogleCalendar;

use Google\Client;
use Google\Service\Oauth2;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CallbackAction
{
    public function __invoke(
        Request $request,
        ConnectAction $connectAction,
    ): string {
        // Google認証画面から返されたstateを取得
        $state = $request->input('state');

        // セッションに保存したstateを取得
        $sessionState = $request->session()->pull('google_calendar_oauth_state');

        // stateが一致しない場合は認証を拒否
        if (! is_string($state) || ! is_string($sessionState) || ! hash_equals($sessionState, $state)) {
            return 'state_error';
        }

        // Google側で認証が拒否された場合
        if ($request->filled('error')) {
            return 'canceled';
        }

        // 認証コードを取得
        $code = $request->input('code');

        if (! is_string($code) || $code === '') {
            return 'code_error';
        }

        // Google OAuthクライアントを生成
        $client = $this->createClient();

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

                return 'auth_error';
            }

            // アクセストークンが取得できなかった場合
            if (! is_string($token['access_token'] ?? null)) {
                return 'token_error';
            }

            // 取得したアクセストークンをクライアントに設定
            $client->setAccessToken($token);

            // Googleカレンダー情報を取得
            $oauth2 = $this->createOauth2($client);
            $userInfo = $oauth2->userinfo->get();

            // メールアドレスが検証済みでない場合は連携を拒否
            if ($userInfo->getVerifiedEmail() !== true || ! is_string($userInfo->getEmail())) {
                return 'email_error';
            }

            // Google連携情報を保存・更新
            $connectAction(
                $request->user(),
                [
                    'email' => $userInfo->getEmail(),
                    'access_token' => $token['access_token'],
                    'refresh_token' => $token['refresh_token'] ?? null,
                    'expires_at' => isset($token['expires_in'])
                        ? now()->addSeconds((int) $token['expires_in'])
                        : null,
                ]
            );

            return 'success';
        } catch (\Throwable $e) {
            Log::error('Google OAuth callback failed.', [
                'message' => $e->getMessage(),
            ]);

            return 'auth_error';
        }
    }

    /**
     * Google OAuthクライアントを生成する。
     */
    protected function createClient(): Client
    {
        return new Client();
    }

    /**
     * Googleユーザー情報取得用のOauth2を生成する。
     */
    protected function createOauth2(Client $client): Oauth2
    {
        return new Oauth2($client);
    }
}
