<?php

declare(strict_types=1);

namespace App\UseCases\GoogleCalendar;

use App\Models\GoogleCredential;
use App\Services\GoogleCalendar\GoogleCalendarService;
use Illuminate\Support\Facades\Log;

final class RefreshTokenAction
{
    public function __invoke(
        GoogleCredential $credential,
        GoogleCalendarService $googleCalendarService,
    ): bool {
        // アクセストークンが有効期限内なら更新しない
        if ($credential->expires_at?->isFuture()) {
            return true;
        }

        // リフレッシュトークンがない場合は更新できない
        if (! $credential->refresh_token) {
            return false;
        }

        try {
            $client = $googleCalendarService->createClient($credential);

            // リフレッシュトークンでアクセストークンを更新
            $token = $client->fetchAccessTokenWithRefreshToken(
                $credential->refresh_token
            );

            if (
                isset($token['error'])
                || ! is_string($token['access_token'] ?? null)
            ) {
                Log::warning('Google Calendar access token refresh failed.', [
                    'credential_id' => $credential->id,
                    'error' => $token['error'] ?? 'Invalid access token.',
                ]);

                return false;
            }

            // 更新されたトークン情報を保存
            $credential->update([
                'access_token' => $token['access_token'],
                'refresh_token' => $token['refresh_token'] ?? $credential->refresh_token,
                'expires_at' => isset($token['expires_in'])
                    ? now()->addSeconds((int) $token['expires_in'])
                    : $credential->expires_at,
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::warning('Google Calendar access token refresh failed.', [
                'credential_id' => $credential->id,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
