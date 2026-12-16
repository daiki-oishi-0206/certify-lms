<?php

declare(strict_types=1);

namespace Tests\Unit\Notifications;

use App\Enums\NotificationType;
use App\Notifications\BusinessNotification;
use Illuminate\Notifications\Messages\MailMessage;
use Tests\TestCase;

class BusinessNotificationTest extends TestCase
{
    public function test_via_returns_database_and_mail_channels(): void
    {
        // Arrange
        $notification = new BusinessNotification(
            NotificationType::MeetingReserved,
            '面談予約のお知らせ',
            '面談予約が入りました。',
        );

        // Act
        $channels = $notification->via(new \stdClass());

        // Assert
        $this->assertSame(['database', 'mail'], $channels);
    }

    public function test_to_database_returns_notification_data(): void
    {
        // Arrange
        $notification = new BusinessNotification(
            NotificationType::MeetingReserved,
            '面談予約のお知らせ',
            '面談予約が入りました。',
            'https://example.com/meetings/1',
        );

        // Act
        $data = $notification->toDatabase(new \stdClass());

        // Assert
        $this->assertSame([
            'type' => 'meeting_reserved',
            'notification_type' => 'meeting_reserved',
            'title' => '面談予約のお知らせ',
            'message' => '面談予約が入りました。',
            'action_url' => 'https://example.com/meetings/1',
        ], $data);
    }

    public function test_database_type_returns_notification_type_value(): void
    {
        // Arrange
        $notification = new BusinessNotification(
            NotificationType::MeetingCanceled,
            '面談キャンセルのお知らせ',
            '面談がキャンセルされました。',
        );

        // Act
        $type = $notification->databaseType(new \stdClass());

        // Assert
        $this->assertSame('meeting_canceled', $type);
    }

    public function test_to_mail_has_certify_lms_subject_and_message(): void
    {
        // Arrange
        $notification = new BusinessNotification(
            NotificationType::MeetingReserved,
            '面談予約のお知らせ',
            '面談予約が入りました。',
        );

        // Act
        $mail = $notification->toMail(new \stdClass());

        // Assert
        $this->assertInstanceOf(MailMessage::class, $mail);
        $this->assertSame('【Certify LMS】面談予約のお知らせ', $mail->subject);
        $this->assertSame('Certify LMS をご利用の皆様へ', $mail->greeting);
        $this->assertContains('面談予約が入りました。', $mail->introLines);
        $this->assertSame('Certify LMS 運営チーム', $mail->salutation);
    }

    public function test_to_mail_includes_action_url_when_provided(): void
    {
        // Arrange
        $actionUrl = 'https://example.com/meetings/1';

        $notification = new BusinessNotification(
            NotificationType::MeetingReserved,
            '面談予約のお知らせ',
            '面談予約が入りました。',
            $actionUrl,
        );

        // Act
        $mail = $notification->toMail(new \stdClass());

        // Assert
        $this->assertSame('詳細を確認する', $mail->actionText);
        $this->assertSame($actionUrl, $mail->actionUrl);
    }

    public function test_to_mail_does_not_include_action_when_url_is_null(): void
    {
        // Arrange
        $notification = new BusinessNotification(
            NotificationType::MeetingReserved,
            '面談予約のお知らせ',
            '面談予約が入りました。',
        );

        // Act
        $mail = $notification->toMail(new \stdClass());

        // Assert
        $this->assertNull($mail->actionText);
        $this->assertNull($mail->actionUrl);
    }
}
