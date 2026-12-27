<?php

declare(strict_types=1);

namespace Tests\Unit\Notifications;

use App\Enums\NotificationType;
use App\Models\Announcement;
use App\Models\User;
use App\Notifications\AdminAnnouncementNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Messages\MailMessage;
use Tests\TestCase;

class AdminAnnouncementNotificationTest extends TestCase
{
    use RefreshDatabase;

    // No.1 通知チャンネルの確認
    public function test_returns_database_and_mail_channels(): void
    {
        $announcement = Announcement::factory()->create();
        $notification = new AdminAnnouncementNotification($announcement);

        $this->assertSame(['database', 'mail'], $notification->via(User::factory()->make()));
    }

    // No.2 データベース通知の内容
    public function test_returns_announcement_data_for_database_notification(): void
    {
        $announcement = Announcement::factory()->create([
            'title' => 'テストタイトル',
            'body' => 'テスト本文',
        ]);

        $notification = new AdminAnnouncementNotification($announcement);

        $data = $notification->toDatabase(User::factory()->make());

        $this->assertSame('テストタイトル', $data['title']);
        $this->assertSame('テスト本文', $data['message']);
        $this->assertSame('テスト本文', $data['body']);
        $this->assertSame(NotificationType::AdminAnnouncement->value, $data['notification_type']);
        $this->assertSame($announcement->id, $data['announcement_id']);
    }

    // No.3 メール件名と本文
    public function test_returns_mail_with_announcement_content(): void
    {
        $announcement = Announcement::factory()->create([
            'title' => 'テストタイトル',
            'body' => 'テスト本文',
        ]);

        $notification = new AdminAnnouncementNotification($announcement);
        $notification->id = 'test-notification-id';
        
        $mail = $notification->toMail(User::factory()->make());

        $this->assertInstanceOf(MailMessage::class, $mail);
        $this->assertSame('【Certify LMS】テストタイトル', $mail->subject);
        $this->assertSame('管理者からのお知らせ', $mail->greeting);
        $this->assertSame('Certify LMS 運営チーム', $mail->salutation);
        $this->assertSame('テスト本文', $mail->introLines[0]);
    }

    // No.4 メールのアクションボタン
    public function test_returns_mail_action_for_notification_detail(): void
    {
        $announcement = Announcement::factory()->create();
        $notification = new AdminAnnouncementNotification($announcement);

        $notification->id = 'test-notification-id';

        $mail = $notification->toMail(User::factory()->make());

        $this->assertSame('お知らせを開く', $mail->actionText);
        $this->assertSame(
            route('notifications.show', 'test-notification-id'),
            $mail->actionUrl,
        );
    }
}
