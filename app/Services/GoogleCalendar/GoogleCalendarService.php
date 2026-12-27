<?php

declare(strict_types=1);

namespace App\Services\GoogleCalendar;

use App\Models\GoogleCredential;
use Carbon\Carbon;
use Google\Client;
use Google\Service\Calendar;
use Google\Service\Calendar\Event;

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

    /**
     * 指定期間内のGoogleカレンダーの予定を取得する。
     *
     * @return array<int, Event>
     */
    public function listEvents(
        GoogleCredential $credential,
        Client $client,
        Carbon $start,
        Carbon $end,
    ): array {
        $calendar = new Calendar($client);

        // 指定期間内の予定を取得
        $events = $calendar->events->listEvents(
            $credential->calendar_id,
            [
                'timeMin' => $start->toRfc3339String(),
                'timeMax' => $end->toRfc3339String(),
                'singleEvents' => true,
                'orderBy' => 'startTime',
            ]
        );

        return $events->getItems() ?? [];
    }
}
