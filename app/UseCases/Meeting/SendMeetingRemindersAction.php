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

                $meetingDateTime = $meeting->scheduled_at->format('Y年n月j日 H:i');
                $meetingUrl = route('meetings.show', $meeting);

                $message = $isEve
                    ? "明日、以下の予定の面談があります。\n面談日時：{$meetingDateTime}\n面談詳細：{$meetingUrl}"
                    : "1時間後、以下の予定の面談があります。\n面談日時：{$meetingDateTime}\n面談詳細：{$meetingUrl}";

                try {
                    $recipient->notify(new BusinessNotification(
                        NotificationType::MeetingReminder,
                        $isEve
                            ? '【Certify LMS】前日リマインド'
                            : '【Certify LMS】1時間前リマインド',
                        $message,
                        $meetingUrl,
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
