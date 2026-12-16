<?php

declare(strict_types=1);

namespace App\Console\Commands\Mentoring;

use App\UseCases\Meeting\SendMeetingRemindersAction;
use Illuminate\Console\Command;

class SendMeetingRemindersCommand extends Command
{
    protected $signature = 'notifications:send-meeting-reminders
                            {--window= : eve または one_hour_before}';

    protected $description = '予約済み面談のリマインダー通知を送信する';

    public function handle(SendMeetingRemindersAction $action): int
    {
        $window = $this->option('window');

        if (! in_array($window, ['eve', 'one_hour_before'], true)) {
            $this->error('windowには eve または one_hour_before を指定してください。');

            return self::FAILURE;
        }

        $count = $action($window);

        return self::SUCCESS;
    }
}
