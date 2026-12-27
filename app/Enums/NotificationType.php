<?php

declare(strict_types=1);

namespace App\Enums;

enum NotificationType: string
{
    case ChatMessageReceived = 'chat_message_received';
    case QaReplyReceived = 'qa_reply_received';
    case CompletionApproved = 'completion_approved';
    case MeetingReserved = 'meeting_reserved';
    case MeetingCanceled = 'meeting_canceled';
    case MeetingReminder = 'meeting_reminder';
    case AdminAnnouncement = 'admin_announcement';
}
