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

        $meetingDateTime = '2026年12月19日 09:00';
        $meetingUrl = route('meetings.show', $meeting);
        $expectedMessage = "明日、以下の予定の面談があります。\n"
            . "面談日時：{$meetingDateTime}\n"
            . "面談詳細：{$meetingUrl}";

        foreach ([$student, $coach] as $recipient) {
            Notification::assertSentTo(
                $recipient,
                BusinessNotification::class,
                fn(BusinessNotification $notification): bool =>
                $notification->toDatabase($recipient)['type'] === NotificationType::MeetingReminder->value
                    && $notification->toDatabase($recipient)['title'] === '【Certify LMS】前日リマインド'
                    && $notification->toDatabase($recipient)['message'] === $expectedMessage
                    && $notification->toDatabase($recipient)['action_url'] === $meetingUrl,
            );
        }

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

        $meeting = Meeting::factory()
            ->reserved()
            ->forStudent($student)
            ->forCoach($coach)
            ->create([
                'scheduled_at' => Carbon::parse('2026-12-18 11:00:00'),
            ]);

        $count = app(SendMeetingRemindersAction::class)('one_hour_before');

        $this->assertSame(2, $count);

        $meetingDateTime = '2026年12月18日 11:00';
        $meetingUrl = route('meetings.show', $meeting);
        $expectedMessage = "1時間後、以下の予定の面談があります。\n"
            . "面談日時：{$meetingDateTime}\n"
            . "面談詳細：{$meetingUrl}";

        foreach ([$student, $coach] as $recipient) {
            Notification::assertSentTo(
                $recipient,
                BusinessNotification::class,
                fn(BusinessNotification $notification): bool =>
                $notification->toDatabase($recipient)['type'] === NotificationType::MeetingReminder->value
                    && $notification->toDatabase($recipient)['title'] === '【Certify LMS】1時間前リマインド'
                    && $notification->toDatabase($recipient)['message'] === $expectedMessage
                    && $notification->toDatabase($recipient)['action_url'] === $meetingUrl,
            );
        }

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