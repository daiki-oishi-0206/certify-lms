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

        /*
         * student用の通知パターン
         */
        $studentNotifications = [];

        if ($chatRoom) {
            $studentNotifications[] = [
                'type' => NotificationType::ChatMessageReceived,
                'title' => 'チャットに新着メッセージがあります',
                'message' => 'コーチからメッセージが届きました。',
                'url' => route('chat.show', $chatRoom->id),
            ];
        }

        if ($qaThread) {
            $studentNotifications[] = [
                'type' => NotificationType::QaReplyReceived,
                'title' => '質問に返信がありました',
                'message' => '投稿した質問にコーチから返信がありました。',
                'url' => route('qa-board.show', $qaThread->id),
            ];
        }

        if ($meeting) {
            $studentNotifications[] = [
                'type' => NotificationType::MeetingReserved,
                'title' => '面談予約が完了しました',
                'message' => '面談の予約が完了しました。',
                'url' => route('meetings.show', $meeting->id),
            ];
        }

        // 通知詳細画面への遷移確認用
        $studentNotifications[] = [
            'type' => NotificationType::ChatMessageReceived,
            'title' => '通知詳細画面の確認用通知',
            'message' => '遷移先の業務画面が設定されていない通知です。',
        ];

        /*
         * coach用の通知パターン
         */
        $coachNotifications = [];

        if ($meeting) {
            $coachNotifications[] = [
                'type' => NotificationType::MeetingReserved,
                'title' => '面談が予約されました',
                'message' => '受講生から面談予約が入りました。',
                'url' => route('meetings.show', $meeting->id),
            ];
        }

        $coachNotifications[] = [
            'type' => NotificationType::QaReplyReceived,
            'title' => '質問に返信がありました',
            'message' => '担当受講生から質問への返信がありました。',
        ];

        // student・coachそれぞれ30件作成
        $this->createNotifications($student, $studentNotifications, 30);
        $this->createNotifications($coach, $coachNotifications, 30);

        /*
         * 別アカウント用の個別通知
         */

        // 面談キャンセル通知
        if ($canceledMeeting) {
            $canceledStudent = User::find($canceledMeeting->student_id);

            if ($canceledStudent && $canceledStudent->id !== $student->id) {
                $this->createNotifications($canceledStudent, [[
                    'type' => NotificationType::MeetingCanceled,
                    'title' => '面談がキャンセルされました',
                    'message' => '予約されていた面談がキャンセルされました。',
                    'url' => route('meetings.show', $canceledMeeting->id),
                ]]);
            }
        }

        // 修了承認通知
        if ($passedEnrollment && $passedStudent && $passedStudent->id !== $student->id) {
            $this->createNotifications($passedStudent, [[
                'type' => NotificationType::CompletionApproved,
                'title' => '修了が承認されました',
                'message' => '受講が修了しました。',
                'url' => route('enrollments.show', $passedEnrollment->id),
            ]]);
        }
    }

    /**
     * 指定ユーザーに通知を作成する
     */
    private function createNotifications(
        User $user,
        array $notifications,
        int $count = 1,
    ): void {
        if (empty($notifications)) {
            return;
        }

        for ($i = 0; $i < $count; $i++) {
            $notification = $notifications[$i % count($notifications)];

            $data = [
                'title' => $notification['title'],
                'message' => $notification['message'],
                'body' => $notification['message'],
                'notification_type' => $notification['type']->value,
                'seeded' => true,
            ];

            if (isset($notification['url'])) {
                $data['action_url'] = $notification['url'];
            }

            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => $notification['type']->value,
                'notifiable_type' => User::class,
                'notifiable_id' => $user->id,
                'data' => json_encode(
                    $data,
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
                ),
                'read_at' => $i % 3 === 0 ? now() : null,
                'created_at' => now()->subMinutes($i * 10),
                'updated_at' => now(),
            ]);
        }
    }
}
