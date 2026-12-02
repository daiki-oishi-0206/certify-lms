<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\NotificationType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $student = User::where('email', 'student@certify-lms.test')->first();
        $coach = User::where('email', 'coach@certify-lms.test')->first();

        if (! $student || ! $coach) {
            return;
        }

        // 再実行時に、このSeederで作成した通知だけを入れ直す
        DB::table('notifications')
            ->where('data', 'like', '%"seeded":true%')
            ->delete();

        $studentEnrollment = DB::table('enrollments')
            ->where('user_id', $student->id)
            ->first();

        $chatRoom = $studentEnrollment
            ? DB::table('chat_rooms')
            ->where('enrollment_id', $studentEnrollment->id)
            ->first()
            : null;

        $qaThread = DB::table('qa_threads')
            ->where('user_id', $student->id)
            ->whereExists(function ($query) use ($student) {
                $query->selectRaw('1')
                    ->from('qa_replies')
                    ->whereColumn('qa_replies.qa_thread_id', 'qa_threads.id')
                    ->where('qa_replies.user_id', '!=', $student->id);
            })
            ->first();

        $meeting = DB::table('meetings')
            ->where('student_id', $student->id)
            ->where('status', 'reserved')
            ->first();

        $canceledMeeting = DB::table('meetings')
            ->where('status', 'canceled')
            ->first();

        // 修了済み受講生を取得
        $passedEnrollment = DB::table('enrollments')
            ->where('status', 'passed')
            ->first();

        $passedStudent = $passedEnrollment
            ? User::find($passedEnrollment->user_id)
            : null;

        $notifications = [];

        if ($chatRoom) {
            $notifications[] = [
                'user' => $student,
                'type' => NotificationType::ChatMessageReceived,
                'title' => 'チャットに新着メッセージがあります',
                'message' => 'コーチからメッセージが届きました。',
                'url' => route('chat.show', $chatRoom->id),
            ];
        }

        if ($qaThread) {
            $notifications[] = [
                'user' => $student,
                'type' => NotificationType::QaReplyReceived,
                'title' => '質問に返信がありました',
                'message' => '投稿した質問にコーチから返信がありました。',
                'url' => route('qa-board.show', $qaThread->id),
            ];
        }

        if ($meeting) {
            $notifications[] = [
                'user' => $coach,
                'type' => NotificationType::MeetingReserved,
                'title' => '面談が予約されました',
                'message' => '受講生から面談予約が入りました。',
                'url' => route('meetings.show', $meeting->id),
            ];
        }

        if ($canceledMeeting) {
            $canceledStudent = User::find($canceledMeeting->student_id);

            if ($canceledStudent) {
                $notifications[] = [
                    'user' => $canceledStudent,
                    'type' => NotificationType::MeetingCanceled,
                    'title' => '面談がキャンセルされました',
                    'message' => '予約されていた面談がキャンセルされました。',
                    'url' => route('meetings.show', $canceledMeeting->id),
                ];
            }
        }

        if ($passedEnrollment && $passedStudent) {
            $notifications[] = [
                'user' => $passedStudent,
                'type' => NotificationType::CompletionApproved,
                'title' => '修了が承認されました',
                'message' => '受講が修了しました。',
                'url' => route('enrollments.show', $passedEnrollment->id),
            ];
        }

        if (empty($notifications)) {
            return;
        }

        // 一覧・ページネーション確認用に30件作成
        for ($i = 0; $i < 30; $i++) {
            $notification = $notifications[$i % count($notifications)];

            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => $notification['type']->value,
                'notifiable_type' => User::class,
                'notifiable_id' => $notification['user']->id,
                'data' => json_encode([
                    'title' => $notification['title'],
                    'message' => $notification['message'],
                    'body' => $notification['message'],
                    'notification_type' => $notification['type']->value,
                    'action_url' => $notification['url'],
                    'seeded' => true,
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'read_at' => $i % 3 === 0 ? now() : null,
                'created_at' => now()->subMinutes($i * 10),
                'updated_at' => now(),
            ]);
        }
    }
}
