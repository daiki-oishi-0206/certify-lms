<?php

declare(strict_types=1);

namespace App\UseCases\GoogleCalendar;

use App\Models\User;

final class ConnectAction
{
    /**
     * Googleアカウント連携情報を保存・更新する。
     *
     * @param array{
     *     email: string,
     *     access_token: string,
     *     refresh_token: ?string,
     *     expires_at: ?\Illuminate\Support\Carbon
     * } $credentials
     */
    public function __invoke(User $user, array $credentials): void
    {
        $credential = $user->googleCredential;

        // リフレッシュトークンが返されない場合は既存の値を維持
        $refreshToken = $credentials['refresh_token'] ?? $credential?->refresh_token;

        // 有効期限が取得できない場合は既存の値を維持
        $expiresAt = $credentials['expires_at'] ?? $credential?->expires_at;

        // Google連携情報を保存・更新
        $user->googleCredential()->updateOrCreate(
            [],
            [
                'google_account_email' => $credentials['email'],
                'calendar_id' => 'primary',
                'access_token' => $credentials['access_token'],
                'refresh_token' => $refreshToken,
                'expires_at' => $expiresAt,
                'connected_at' => now(),
            ]
        );
    }
}
