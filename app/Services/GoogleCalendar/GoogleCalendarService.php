<?php

declare(strict_types=1);

namespace App\Services\GoogleCalendar;

use App\Models\GoogleCredential;
use Google\Client;

final class GoogleCalendarService
{
    /**
     * Google Calendar API用のクライアントを生成する。
     */
    public function createClient(GoogleCredential $credential): Client
    {
        $client = new Client();

        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));
        $client->setAccessToken([
            'access_token' => $credential->access_token,
            'refresh_token' => $credential->refresh_token,
        ]);

        return $client;
    }
}
