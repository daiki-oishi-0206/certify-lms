<?php

declare(strict_types=1);

namespace App\UseCases\Meeting;

use App\Enums\MeetingStatus;
use App\Enums\NotificationType;
use App\Enums\UserStatus;
use App\Models\Meeting;
use App\Notifications\BusinessNotification;
use Illuminate\Support\Facades\DB;
use Throwable;

class SendMeetingRemindersAction
{
    public function __invoke(string $window): int
    {
        $meetingsQuery = Meeting::query()
            ->with(['student', 'coach'])
            ->where('status', MeetingStatus::Reserved->value);

        if ($window === 'eve') {
            $tomorrow = now()->addDay();

            $meetingsQuery->whereBetween('scheduled_at', [
                $tomorrow->copy()->startOfDay(),
                $tomorrow->copy()->endOfDay(),
            ]);
        } else {
            $targetAt = now()->addHour();

            $meetingsQuery->whereBetween('scheduled_at', [
                $targetAt->copy()->startOfMinute(),
                $targetAt->copy()->endOfMinute(),
            ]);
        }

        $meetings = $meetingsQuery
            ->orderBy('id')
            ->get();

        $count = 0;

        foreach ($meetings as $meeting) {
            $recipients = [
                $meeting->student,
                $meeting->coach,
            ];

            foreach ($recipients as $recipient) {
                if (
                    $recipient === null
                    || ! in_array($recipient->status, [
                        UserStatus::InProgress,
                        UserStatus::Graduated,
                    ], true)
                ) {
                    continue;
                }

                $inserted = DB::table('meeting_reminder_deliveries')
                    ->insertOrIgnore([
                        'meeting_id' => $meeting->id,
                        'user_id' => $recipient->id,
                        'window' => $window,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                if ($inserted === 0) {
                    continue;
                }

                $isEve = $window === 'eve';

                try {
                    $recipient->notify(new BusinessNotification(
                        NotificationType::MeetingReminder,
                        $isEve
                            ? '面談前日のお知らせ'
                            : '面談開始1時間前のお知らせ',
                        $isEve
                            ? '明日、面談の予定があります。'
                            : '1時間後に面談の予定があります。',
                        route('meetings.show', $meeting),
                    ));

                    $count++;
                } catch (Throwable $e) {
                    // 送信失敗時も配信履歴は残し、次の受信者の処理を継続する
                    report($e);
                }
            }
        }

        return $count;
    }
}
