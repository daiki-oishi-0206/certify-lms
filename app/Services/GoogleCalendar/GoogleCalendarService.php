<?php

declare(strict_types=1);

namespace App\Services\GoogleCalendar;

use App\Models\GoogleCredential;
use Carbon\Carbon;
use Google\Client;
use Google\Service\Calendar;
use Google\Service\Calendar\Event;
use App\Models\Meeting;

class GoogleCalendarService
{

    /**
     * Google Calendarサービスを生成する。
     */
    protected function createCalendar(Client $client): Calendar
    {
        return new Calendar($client);
    }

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
        $calendar = $this->createCalendar($client);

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

    /**
     * Googleカレンダーに面談予定を登録する。
     */
    public function createEvent(
        GoogleCredential $credential,
        Client $client,
        Meeting $meeting,
    ): Event {
        $calendar = $this->createCalendar($client);

        $event = new Event();

        $event->setSummary('面談：' . $meeting->topic);
        $event->setDescription(implode("\n", [
            'コーチ：' . $meeting->coach->name,
            '受講生：' . $meeting->student->name,
            '面談URL：' . ($meeting->meeting_url_snapshot ?? '未設定'),
        ]));

        $start = new \Google\Service\Calendar\EventDateTime();
        $start->setDateTime($meeting->scheduled_at->toRfc3339String());

        $end = new \Google\Service\Calendar\EventDateTime();
        $end->setDateTime(
            $meeting->scheduled_at->copy()->addMinutes(60)->toRfc3339String()
        );

        $event->setStart($start);
        $event->setEnd($end);

        return $calendar->events->insert(
            $credential->calendar_id,
            $event,
        );
    }

    /**
     * Googleカレンダーから面談予定を削除する。
     */
    public function deleteEvent(
        GoogleCredential $credential,
        Client $client,
        string $eventId,
    ): void {
        $calendar = $this->createCalendar($client);

        // GoogleイベントIDを指定して予定を削除
        $calendar->events->delete(
            $credential->calendar_id,
            $eventId,
        );
    }
}
