<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\NotificationType;
use Tests\TestCase;

class NotificationTypeTest extends TestCase
{
    public function test_enum_lists_seven_notification_types(): void
    {
        $values = array_map(
            fn(NotificationType $type) => $type->value,
            NotificationType::cases(),
        );

        $this->assertEqualsCanonicalizing(
            [
                'chat_message_received',
                'qa_reply_received',
                'completion_approved',
                'meeting_reserved',
                'meeting_canceled',
                'meeting_reminder',
                'admin_announcement',
            ],
            $values,
        );
    }
}
