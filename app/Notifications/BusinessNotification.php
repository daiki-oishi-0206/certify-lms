<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\NotificationType;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BusinessNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly NotificationType $notificationType,
        private readonly string $title,
        private readonly string $message,
        private readonly ?string $actionUrl = null,
    ) {}

    /**
     * 通知の送信先を指定
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * DBに保存する通知データ
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => $this->notificationType->value,
            'notification_type' => $this->notificationType->value,
            'title' => $this->title,
            'message' => $this->message,
            'action_url' => $this->actionUrl,
        ];
    }

    /**
     * 通知テーブルのtypeカラムに保存する値
     */
    public function databaseType(object $notifiable): string
    {
        return $this->notificationType->value;
    }

    /**
     * メール通知の内容
     */
    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('【Certify LMS】'.$this->title)
            ->greeting('Certify LMS をご利用の皆様へ')
            ->line($this->message);

        if ($this->actionUrl !== null) {
            $mail->action('詳細を確認する', $this->actionUrl);
        }

        return $mail->salutation('Certify LMS 運営チーム');
    }
}
