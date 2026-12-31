<?php

declare(strict_types=1);

namespace App\UseCases\GoogleCalendar;

use Google\Client;
use Google\Service\Calendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class RedirectAction
{
    public function __invoke(Request $request): RedirectResponse
    {
        // Google OAuthクライアントを生成
        $client = new Client();

        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));
        $client->setRedirectUri(config('services.google.redirect'));

        // Google Calendar APIの利用権限を設定
        $client->addScope(Calendar::CALENDAR);

        // Googleアカウントのメールアドレス取得権限を設定
        $client->addScope('https://www.googleapis.com/auth/userinfo.email');

        // リフレッシュトークンを取得するための設定
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        // OAuthのstateを生成してセッションに保存
        $state = Str::random(40);
        $request->session()->put('google_calendar_oauth_state', $state);
        $client->setState($state);

        // Google認証画面へリダイレクト
        return redirect()->away($client->createAuthUrl());
    }
}
