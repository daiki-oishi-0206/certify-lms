<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AnnouncementTargetType;
use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Announcement;
use App\Models\Certification;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AnnouncementSeeder extends Seeder
{
    /**
     * 管理者お知らせと受講生向け通知を登録する。
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            // このSeederが作成した通知だけを削除
            DB::table('notifications')
                ->where('data', 'like', '%"announcement_seeded":true%')
                ->delete();

            // このSeederが作成したお知らせを削除
            Announcement::query()
                ->where('title', 'like', '[Seed] %')
                ->delete();

            $admin = User::query()
                ->where('email', 'admin@certify-lms.test')
                ->firstOrFail();

            // 受講中の受講生のみを対象とする
            $eligibleStudents = User::query()
                ->where('role', UserRole::Student->value)
                ->where('status', UserStatus::InProgress->value);

            // 全受講生向けの配信対象
            $allStudents = (clone $eligibleStudents)->get();

            // 受講中の受講生が受講登録している資格を1つ取得
            $certification = Certification::query()
                ->whereHas('enrollments', function ($query) use ($eligibleStudents): void {
                    $query->whereIn(
                        'user_id',
                        (clone $eligibleStudents)->select('users.id'),
                    );
                })
                ->firstOrFail();

            // 指定資格を受講中の受講生
            $certificationStudents = (clone $eligibleStudents)
                ->whereHas('enrollments', function ($query) use ($certification): void {
                    $query->where('certification_id', $certification->id);
                })
                ->get();

            // 個人指定の対象受講生
            $targetStudent = (clone $eligibleStudents)
                ->where('email', 'student@certify-lms.test')
                ->firstOrFail();

            $announcements = [
                [
                    'title' => '[Seed] 全受講生向けのお知らせ',
                    'body' => '全受講生向けのお知らせです。学習を進める際にご確認ください。',
                    'target_type' => AnnouncementTargetType::AllStudents,
                    'target_certification_id' => null,
                    'target_user_id' => null,
                    'recipients' => $allStudents,
                ],
                [
                    'title' => '[Seed] 資格指定のお知らせ',
                    'body' => "{$certification->name}を受講中の皆さんへのお知らせです。",
                    'target_type' => AnnouncementTargetType::Certification,
                    'target_certification_id' => $certification->id,
                    'target_user_id' => null,
                    'recipients' => $certificationStudents,
                ],
                [
                    'title' => '[Seed] 個別受講生向けのお知らせ',
                    'body' => '特定の受講生に向けた個別のお知らせです。',
                    'target_type' => AnnouncementTargetType::User,
                    'target_certification_id' => null,
                    'target_user_id' => $targetStudent->id,
                    'recipients' => collect([$targetStudent]),
                ],
            ];

            // ページネーション確認用のお知らせを22件追加
            for ($i = 1; $i <= 22; $i++) {
                $announcements[] = [
                    'title' => sprintf('[Seed] ページネーション確認用のお知らせ %02d', $i),
                    'body' => 'ページネーション確認用のお知らせです。',
                    'target_type' => AnnouncementTargetType::AllStudents,
                    'target_certification_id' => null,
                    'target_user_id' => null,
                    'recipients' => $allStudents,
                ];
            }

            foreach ($announcements as $item) {
                $dispatchedAt = now();

                $announcement = Announcement::query()->create([
                    'created_by_user_id' => $admin->id,
                    'title' => $item['title'],
                    'body' => $item['body'],
                    'target_type' => $item['target_type'],
                    'target_certification_id' => $item['target_certification_id'],
                    'target_user_id' => $item['target_user_id'],
                    'dispatched_count' => $item['recipients']->count(),
                    'dispatched_at' => $dispatchedAt,
                ]);

                foreach ($item['recipients'] as $student) {
                    $notificationType = NotificationType::AdminAnnouncement;

                    DB::table('notifications')->insert([
                        'id' => Str::uuid()->toString(),
                        'type' => $notificationType->value,
                        'notifiable_type' => User::class,
                        'notifiable_id' => $student->id,
                        'data' => json_encode([
                            'title' => $announcement->title,
                            'message' => $announcement->body,
                            'body' => $announcement->body,
                            'notification_type' => $notificationType->value,
                            'announcement_id' => $announcement->id,
                            'announcement_seeded' => true,
                        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                        'read_at' => null,
                        'created_at' => $dispatchedAt,
                        'updated_at' => $dispatchedAt,
                    ]);
                }
            }
        });
    }
}
