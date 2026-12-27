<?php

declare(strict_types=1);

namespace Tests\Feature\Commands;

use App\UseCases\Meeting\SendMeetingRemindersAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SendMeetingRemindersCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_executes_action_with_eve_window(): void
    {
        $this->mock(SendMeetingRemindersAction::class)
            ->shouldReceive('__invoke')
            ->once()
            ->with('eve')
            ->andReturn(0);

        $this->artisan('notifications:send-meeting-reminders --window=eve')
            ->assertExitCode(0);
    }

    public function test_command_executes_action_with_one_hour_before_window(): void
    {
        $this->mock(SendMeetingRemindersAction::class)
            ->shouldReceive('__invoke')
            ->once()
            ->with('one_hour_before')
            ->andReturn(0);

        $this->artisan('notifications:send-meeting-reminders --window=one_hour_before')
            ->assertExitCode(0);
    }

    public function test_command_rejects_invalid_window(): void
    {
        $this->mock(SendMeetingRemindersAction::class)
            ->shouldNotReceive('__invoke');

        $this->artisan('notifications:send-meeting-reminders --window=invalid')
            ->expectsOutputToContain('windowには eve または one_hour_before を指定してください。')
            ->assertExitCode(1);
    }

    public function test_command_rejects_missing_window(): void
    {
        $this->mock(SendMeetingRemindersAction::class)
            ->shouldNotReceive('__invoke');

        $this->artisan('notifications:send-meeting-reminders')
            ->expectsOutputToContain('windowには eve または one_hour_before を指定してください。')
            ->assertExitCode(1);
    }
}
