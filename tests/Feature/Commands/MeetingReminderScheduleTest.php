<?php

declare(strict_types=1);

namespace Tests\Feature\Commands;

use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class MeetingReminderScheduleTest extends TestCase
{
    public function test_eve_reminder_is_scheduled_every_minute(): void
    {
        $events = app(Schedule::class)->events();

        $event = collect($events)->first(
            fn($event): bool =>
            str_contains(
                $event->command,
                'notifications:send-meeting-reminders --window=eve',
            ),
        );

        $this->assertNotNull($event);
        $this->assertSame('* * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }

    public function test_one_hour_before_reminder_is_scheduled_every_minute(): void
    {
        $events = app(Schedule::class)->events();

        $event = collect($events)->first(
            fn($event): bool =>
            str_contains(
                $event->command,
                'notifications:send-meeting-reminders --window=one_hour_before',
            ),
        );

        $this->assertNotNull($event);
        $this->assertSame('* * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }
}
