<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\GoogleCredential;
use App\Models\Meeting;
use App\Models\User;
use App\Services\GoogleCalendar\GoogleCalendarService;
use Carbon\Carbon;
use Google\Client;
use Google\Service\Calendar;
use Google\Service\Calendar\Event;
use Google\Service\Calendar\Resource\Events;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class GoogleCalendarServiceTest extends TestCase
{
    use RefreshDatabase;

    // No.1 Googleクライアント生成
    public function test_create_client_sets_credentials(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
        ]);

        $credential = new GoogleCredential([
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
        ]);

        $client = app(GoogleCalendarService::class)->createClient($credential);

        $this->assertInstanceOf(Client::class, $client);
        $this->assertSame('test-access-token', $client->getAccessToken()['access_token']);
        $this->assertSame('test-refresh-token', $client->getAccessToken()['refresh_token']);
    }

    // No.2 Google予定取得
    public function test_list_events_returns_events_in_specified_period(): void
    {
        $credential = new GoogleCredential([
            'calendar_id' => 'primary',
        ]);

        $client = Mockery::mock(Client::class);
        $eventsResource = Mockery::mock(Events::class);
        $event = new Event();

        $start = Carbon::parse('2026-12-30 10:00:00');
        $end = Carbon::parse('2026-12-30 18:00:00');

        $response = Mockery::mock();
        $response->shouldReceive('getItems')
            ->once()
            ->andReturn([$event]);

        $eventsResource->shouldReceive('listEvents')
            ->once()
            ->with('primary', [
                'timeMin' => $start->toRfc3339String(),
                'timeMax' => $end->toRfc3339String(),
                'singleEvents' => true,
                'orderBy' => 'startTime',
            ])
            ->andReturn($response);

        $service = $this->createServiceWithEventsResource(
            $eventsResource,
            $client,
        );

        $result = $service->listEvents(
            $credential,
            $client,
            $start,
            $end,
        );

        $this->assertSame([$event], $result);
    }

    // No.3 Google予定登録
    public function test_create_event_returns_created_event(): void
    {
        $coach = User::factory()->coach()->create();
        $student = User::factory()->student()->create();

        $meeting = Meeting::factory()
            ->forCoach($coach)
            ->forStudent($student)
            ->reserved()
            ->create([
                'topic' => 'テスト面談',
                'scheduled_at' => Carbon::parse('2026-12-30 10:00:00'),
                'meeting_url_snapshot' => 'https://example.com/meeting',
            ]);

        $meeting->load(['coach', 'student']);

        $credential = new GoogleCredential([
            'calendar_id' => 'primary',
        ]);

        $client = Mockery::mock(Client::class);
        $eventsResource = Mockery::mock(Events::class);

        $createdEvent = new Event();
        $createdEvent->setId('created-event-123');

        $eventsResource->shouldReceive('insert')
            ->once()
            ->withArgs(function ($calendarId, $event) use ($meeting) {
                return $calendarId === 'primary'
                    && $event instanceof Event
                    && $event->getSummary() === '面談：テスト面談'
                    && str_contains($event->getDescription(), $meeting->coach->name)
                    && str_contains($event->getDescription(), $meeting->student->name)
                    && $event->getStart()->getDateTime() === $meeting->scheduled_at->toRfc3339String()
                    && $event->getEnd()->getDateTime() === $meeting->scheduled_at->copy()->addMinutes(60)->toRfc3339String();
            })
            ->andReturn($createdEvent);

        $service = $this->createServiceWithEventsResource(
            $eventsResource,
            $client,
        );

        $result = $service->createEvent(
            $credential,
            $client,
            $meeting,
        );

        $this->assertSame($createdEvent, $result);
    }

    // No.4 Google予定削除
    public function test_delete_event_calls_google_api_with_event_id(): void
    {
        $credential = new GoogleCredential([
            'calendar_id' => 'primary',
        ]);

        $client = Mockery::mock(Client::class);
        $eventsResource = Mockery::mock(Events::class);

        $eventsResource->shouldReceive('delete')
            ->once()
            ->with('primary', 'event-123');

        $service = $this->createServiceWithEventsResource(
            $eventsResource,
            $client,
        );

        $service->deleteEvent(
            $credential,
            $client,
            'event-123',
        );

        $this->assertTrue(true);
    }

    /**
     * テスト用のGoogle Calendarサービスを生成する。
     */
    private function createServiceWithEventsResource(
        Events $eventsResource,
        Client $client,
    ): GoogleCalendarService {
        // 実際のCalendarを生成し、eventsだけモックに差し替える
        $calendar = new Calendar($client);
        $calendar->events = $eventsResource;

        // createCalendar()を上書きしてテスト用Calendarを返す
        return new class($calendar) extends GoogleCalendarService {
            public function __construct(
                private Calendar $calendar,
            ) {}

            protected function createCalendar(Client $client): Calendar
            {
                return $this->calendar;
            }
        };
    }
}
