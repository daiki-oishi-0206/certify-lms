<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Meeting;

use App\Enums\NotificationType;
use App\Models\Meeting;
use App\Models\User;
use App\Notifications\BusinessNotification;
use App\UseCases\Meeting\SendMeetingRemindersAction;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SendMeetingRemindersActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_sends_eve_reminder_to_student_and_coach(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 18:00:00'));

        Notification::fake();

        $student = User::factory()->student()->inProgress()->create();
        $coach = User::factory()->coach()->graduated()->create();

        $meeting = Meeting::factory()
            ->reserved()
            ->forStudent($student)
            ->forCoach($coach)
            ->create([
                'scheduled_at' => Carbon::parse('2026-12-19 09:00:00'),
            ]);

        $count = app(SendMeetingRemindersAction::class)('eve');

        $this->assertSame(2, $count);

        Notification::assertSentTo(
            $student,
            BusinessNotification::class,
            fn(BusinessNotification $notification): bool =>
            $notification->toDatabase($student)['type'] === NotificationType::MeetingReminder->value
                && $notification->toDatabase($student)['title'] === '面談前日のお知らせ',
        );

        Notification::assertSentTo(
            $coach,
            BusinessNotification::class,
            fn(BusinessNotification $notification): bool =>
            $notification->toDatabase($coach)['type'] === NotificationType::MeetingReminder->value
                && $notification->toDatabase($coach)['message'] === '明日、面談の予定があります。',
        );

        $this->assertDatabaseCount('meeting_reminder_deliveries', 2);

        $this->assertDatabaseHas('meeting_reminder_deliveries', [
            'meeting_id' => $meeting->id,
            'user_id' => $student->id,
            'window' => 'eve',
        ]);
    }

    public function test_sends_one_hour_before_reminder_to_student_and_coach(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 10:00:00'));

        Notification::fake();

        $student = User::factory()->student()->inProgress()->create();
        $coach = User::factory()->coach()->inProgress()->create();

        Meeting::factory()
            ->reserved()
            ->forStudent($student)
            ->forCoach($coach)
            ->create([
                'scheduled_at' => now()->addHour()->startOfMinute(),
            ]);

        $count = app(SendMeetingRemindersAction::class)('one_hour_before');

        $this->assertSame(2, $count);

        Notification::assertSentTo(
            $student,
            BusinessNotification::class,
            fn(BusinessNotification $notification): bool =>
            $notification->toDatabase($student)['type'] === NotificationType::MeetingReminder->value
                && $notification->toDatabase($student)['title'] === '面談開始1時間前のお知らせ'
                && $notification->toDatabase($student)['message'] === '1時間後に面談の予定があります。',
        );

        Notification::assertSentTo(
            $coach,
            BusinessNotification::class,
        );

        $this->assertDatabaseCount('meeting_reminder_deliveries', 2);
    }

    public function test_skips_canceled_meetings(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 18:00:00'));

        Notification::fake();

        $student = User::factory()->student()->inProgress()->create();
        $coach = User::factory()->coach()->inProgress()->create();

        Meeting::factory()
            ->canceled()
            ->forStudent($student)
            ->forCoach($coach)
            ->create([
                'scheduled_at' => Carbon::parse('2026-12-19 09:00:00'),
            ]);

        $count = app(SendMeetingRemindersAction::class)('eve');

        $this->assertSame(0, $count);

        Notification::assertNothingSent();

        $this->assertDatabaseCount('meeting_reminder_deliveries', 0);
    }

    public function test_skips_meetings_outside_the_window(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 18:00:00'));

        Notification::fake();

        $student = User::factory()->student()->inProgress()->create();
        $coach = User::factory()->coach()->inProgress()->create();

        Meeting::factory()
            ->reserved()
            ->forStudent($student)
            ->forCoach($coach)
            ->create([
                'scheduled_at' => Carbon::parse('2026-12-20 09:00:00'),
            ]);

        $count = app(SendMeetingRemindersAction::class)('eve');

        $this->assertSame(0, $count);

        Notification::assertNothingSent();

        $this->assertDatabaseCount('meeting_reminder_deliveries', 0);
    }

    public function test_skips_withdrawn_student(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 18:00:00'));

        Notification::fake();

        $student = User::factory()->student()->withdrawn()->create();
        $coach = User::factory()->coach()->inProgress()->create();

        Meeting::factory()
            ->reserved()
            ->forStudent($student)
            ->forCoach($coach)
            ->create([
                'scheduled_at' => Carbon::parse('2026-12-19 09:00:00'),
            ]);

        $count = app(SendMeetingRemindersAction::class)('eve');

        $this->assertSame(1, $count);

        Notification::assertNotSentTo($student, BusinessNotification::class);
        Notification::assertSentTo($coach, BusinessNotification::class);

        $this->assertDatabaseCount('meeting_reminder_deliveries', 1);
    }

    public function test_skips_withdrawn_coach(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 18:00:00'));

        Notification::fake();

        $student = User::factory()->student()->inProgress()->create();
        $coach = User::factory()->coach()->withdrawn()->create();

        Meeting::factory()
            ->reserved()
            ->forStudent($student)
            ->forCoach($coach)
            ->create([
                'scheduled_at' => Carbon::parse('2026-12-19 09:00:00'),
            ]);

        $count = app(SendMeetingRemindersAction::class)('eve');

        $this->assertSame(1, $count);

        Notification::assertSentTo($student, BusinessNotification::class);
        Notification::assertNotSentTo($coach, BusinessNotification::class);

        $this->assertDatabaseCount('meeting_reminder_deliveries', 1);
    }

    public function test_does_not_send_duplicate_reminders(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 18:00:00'));

        Notification::fake();

        $student = User::factory()->student()->inProgress()->create();
        $coach = User::factory()->coach()->inProgress()->create();

        Meeting::factory()
            ->reserved()
            ->forStudent($student)
            ->forCoach($coach)
            ->create([
                'scheduled_at' => Carbon::parse('2026-12-19 09:00:00'),
            ]);

        $action = app(SendMeetingRemindersAction::class);

        $firstCount = $action('eve');
        $secondCount = $action('eve');

        $this->assertSame(2, $firstCount);
        $this->assertSame(0, $secondCount);

        Notification::assertSentTo($student, BusinessNotification::class);
        Notification::assertSentTo($coach, BusinessNotification::class);

        $this->assertDatabaseCount('meeting_reminder_deliveries', 2);
    }
}
