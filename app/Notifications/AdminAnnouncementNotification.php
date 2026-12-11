<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\Announcement;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class AdminAnnouncementNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Announcement $announcement,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->announcement->title,
            'message' => $this->announcement->body,
            'body' => $this->announcement->body,
            'notification_type' => NotificationType::AdminAnnouncement->value,
            'announcement_id' => $this->announcement->id,
        ];
    }
    
    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('【Certify LMS】' . $this->announcement->title)
            ->greeting('Certify LMS をご利用の皆様へ')
            ->line($this->announcement->body);

        $mail->action(
            '詳細を確認する',
            route('notifications.show', $this->id),
        );

        return $mail->salutation('Certify LMS 運営チーム');
    }
}
