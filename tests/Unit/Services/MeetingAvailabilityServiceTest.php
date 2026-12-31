<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Exceptions\Mentoring\MeetingOutOfAvailabilityException;
use App\Models\Certification;
use App\Models\CoachAvailability;
use App\Models\GoogleCredential;
use App\Models\Meeting;
use App\Models\User;
use App\Services\GoogleCalendar\GoogleCalendarService;
use App\Services\MeetingAvailabilityService;
use App\UseCases\GoogleCalendar\RefreshTokenAction;
use Carbon\Carbon;
use Google\Client;
use Google\Service\Calendar\Event;
use Google\Service\Calendar\EventDateTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
use Mockery;

class MeetingAvailabilityServiceTest extends TestCase
{
    use RefreshDatabase;

    private function attachCoach(Certification $certification, User $coach): void
    {
        $certification->coaches()->attach($coach->id, [
            'id' => (string) Str::ulid(),
            'assigned_by_user_id' => User::factory()->admin()->create()->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);
    }

    public function test_returns_60min_slots_for_active_availability(): void
    {
        $certification = Certification::factory()->published()->create();
        $coach = User::factory()->coach()->create();
        $this->attachCoach($certification, $coach);

        $date = Carbon::parse('2026-06-01'); // Monday (dayOfWeek=1)
        CoachAvailability::factory()->forCoach($coach)->onDay(1)->timeRange('09:00:00', '12:00:00')->create();

        $slots = app(MeetingAvailabilityService::class)->slotsForCertification($certification, $date);

        // 09-10 / 10-11 / 11-12 の 3 枠
        $this->assertCount(3, $slots);
        $this->assertSame('2026-06-01T09:00:00+09:00', $slots->first()['slot_start']->toIso8601String());
        $this->assertSame(1, $slots->first()['available_coach_count']);
    }

    public function test_excludes_existing_reserved_meetings(): void
    {
        $certification = Certification::factory()->published()->create();
        $coach = User::factory()->coach()->create();
        $student = User::factory()->student()->create();
        $this->attachCoach($certification, $coach);

        $date = Carbon::parse('2026-06-01');
        CoachAvailability::factory()->forCoach($coach)->onDay(1)->timeRange('09:00:00', '12:00:00')->create();
        // 10:00 にすでに予約あり
        Meeting::factory()->reserved()->forCoach($coach)->forStudent($student)->create([
            'scheduled_at' => Carbon::parse('2026-06-01 10:00:00'),
        ]);

        $slots = app(MeetingAvailabilityService::class)->slotsForCertification($certification, $date);

        $times = $slots->map(fn (array $s) => $s['slot_start']->format('H:i'))->all();
        $this->assertEquals(['09:00', '11:00'], $times);
    }

    public function test_excludes_inactive_availability(): void
    {
        $certification = Certification::factory()->published()->create();
        $coach = User::factory()->coach()->create();
        $this->attachCoach($certification, $coach);

        $date = Carbon::parse('2026-06-01');
        CoachAvailability::factory()->forCoach($coach)->onDay(1)->timeRange('09:00:00', '11:00:00')->inactive()->create();

        $slots = app(MeetingAvailabilityService::class)->slotsForCertification($certification, $date);

        $this->assertCount(0, $slots);
    }

    public function test_unions_multiple_coaches_into_available_count(): void
    {
        $certification = Certification::factory()->published()->create();
        $coachA = User::factory()->coach()->create();
        $coachB = User::factory()->coach()->create();
        $this->attachCoach($certification, $coachA);
        $this->attachCoach($certification, $coachB);

        $date = Carbon::parse('2026-06-01');
        CoachAvailability::factory()->forCoach($coachA)->onDay(1)->timeRange('09:00:00', '10:00:00')->create();
        CoachAvailability::factory()->forCoach($coachB)->onDay(1)->timeRange('09:00:00', '10:00:00')->create();

        $slots = app(MeetingAvailabilityService::class)->slotsForCertification($certification, $date);

        $this->assertCount(1, $slots);
        $this->assertSame(2, $slots->first()['available_coach_count']);
    }

    public function test_validate_slot_throws_when_outside_availability(): void
    {
        $certification = Certification::factory()->published()->create();
        $coach = User::factory()->coach()->create();
        $this->attachCoach($certification, $coach);
        CoachAvailability::factory()->forCoach($coach)->onDay(1)->timeRange('09:00:00', '10:00:00')->create();

        $this->expectException(MeetingOutOfAvailabilityException::class);

        // 月曜の枠は 09-10 のみ。15:00 は枠外
        app(MeetingAvailabilityService::class)->validateSlot($certification, Carbon::parse('2026-06-01 15:00:00'));
    }

    public function test_validate_slot_succeeds_when_in_availability(): void
    {
        $certification = Certification::factory()->published()->create();
        $coach = User::factory()->coach()->create();
        $this->attachCoach($certification, $coach);
        CoachAvailability::factory()->forCoach($coach)->onDay(1)->timeRange('09:00:00', '12:00:00')->create();

        // 例外が起きないことを確認
        app(MeetingAvailabilityService::class)->validateSlot($certification, Carbon::parse('2026-06-01 09:00:00'));
        $this->addToAssertionCount(1);
    }

    // No.7 Google予定と重複する枠の除外
    public function test_excludes_slots_overlapping_google_calendar_events(): void
    {
        // Arrange
        $certification = Certification::factory()->published()->create();
        $coach = User::factory()->coach()->create();
        $this->attachCoach($certification, $coach);

        $date = Carbon::parse('2026-06-01');

        CoachAvailability::factory()
            ->forCoach($coach)
            ->onDay(1)
            ->timeRange('09:00:00', '12:00:00')
            ->create();

        // Googleカレンダーに10:00〜11:00の予定を作成
        $event = new Event();
        $event->setStart(
            new EventDateTime(['dateTime' => '2026-06-01T10:00:00+09:00'])
        );
        $event->setEnd(
            new EventDateTime(['dateTime' => '2026-06-01T11:00:00+09:00'])
        );

        $coach->googleCredential()->create([
            'google_account_email' => 'coach@example.com',
            'calendar_id' => 'primary',
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
            'expires_at' => now()->addHour(),
            'connected_at' => now(),
        ]);

        $service = $this->createServiceWithGoogleEvents([$event]);

        // Act
        $slots = $this->createAvailabilityService($service)
            ->slotsForCertification($certification, $date);

        // Assert
        $times = $slots->map(
            fn(array $slot) => $slot['slot_start']->format('H:i')
        )->all();

        $this->assertSame(['09:00', '11:00'], $times);
    }

    // No.8 Google未連携時の空き枠表示
    public function test_keeps_available_slots_when_coach_is_not_connected_to_google(): void
    {
        // Arrange
        $certification = Certification::factory()->published()->create();
        $coach = User::factory()->coach()->create();
        $this->attachCoach($certification, $coach);

        $date = Carbon::parse('2026-06-01');

        CoachAvailability::factory()
            ->forCoach($coach)
            ->onDay(1)
            ->timeRange('09:00:00', '11:00:00')
            ->create();

        $service = $this->createServiceWithGoogleEvents([]);

        // Act
        $slots = $this->createAvailabilityService($service)
            ->slotsForCertification($certification, $date);

        // Assert
        $this->assertCount(2, $slots);

        $times = $slots->map(
            fn(array $slot) => $slot['slot_start']->format('H:i')
        )->all();

        $this->assertSame(['09:00', '10:00'], $times);
    }

    // No.9 Google API失敗時の空き枠表示
    public function test_keeps_available_slots_when_google_calendar_api_fails(): void
    {
        // Arrange
        $certification = Certification::factory()->published()->create();
        $coach = User::factory()->coach()->create();
        $this->attachCoach($certification, $coach);

        $date = Carbon::parse('2026-06-01');

        CoachAvailability::factory()
            ->forCoach($coach)
            ->onDay(1)
            ->timeRange('09:00:00', '11:00:00')
            ->create();

        $coach->googleCredential()->create([
            'google_account_email' => 'coach@example.com',
            'calendar_id' => 'primary',
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
            'expires_at' => now()->addHour(),
            'connected_at' => now(),
        ]);

        $service = $this->createServiceWithGoogleEvents(
            [],
            shouldThrow: true,
        );

        // Act
        $slots = $this->createAvailabilityService($service)
            ->slotsForCertification($certification, $date);

        // Assert
        $this->assertCount(2, $slots);

        $times = $slots->map(
            fn(array $slot) => $slot['slot_start']->format('H:i')
        )->all();

        $this->assertSame(['09:00', '10:00'], $times);
    }

    /**
     * Google Calendarサービスのテスト用インスタンスを生成する。
     */
    private function createServiceWithGoogleEvents(
        array $events,
        bool $shouldThrow = false,
    ): GoogleCalendarService {
        $client = Mockery::mock(Client::class);

        return new class($client, $events, $shouldThrow) extends GoogleCalendarService {
            public function __construct(
                private Client $client,
                private array $events,
                private bool $shouldThrow,
            ) {}

            public function createClient(GoogleCredential $credential): Client
            {
                return $this->client;
            }

            public function listEvents(
                GoogleCredential $credential,
                Client $client,
                Carbon $start,
                Carbon $end,
            ): array {
                if ($this->shouldThrow) {
                    throw new \RuntimeException('Google Calendar API error');
                }

                return $this->events;
            }
        };
    }

    /**
     * テスト用MeetingAvailabilityServiceを生成する。
     */
    private function createAvailabilityService(
        GoogleCalendarService $googleCalendarService,
    ): MeetingAvailabilityService {
        return new MeetingAvailabilityService(
            $googleCalendarService,
            app(RefreshTokenAction::class),
        );
    }
}
