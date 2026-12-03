<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Chat;

use App\Enums\NotificationType;
use App\Enums\UserStatus;
use App\Events\ChatMessageSent;
use App\Models\ChatMember;
use App\Models\ChatRoom;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\BusinessNotification;
use App\UseCases\Chat\StoreMessageAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StoreMessageActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_insert_message_and_update_sender_last_read_at(): void
    {
        Event::fake([ChatMessageSent::class]);

        $sender = User::factory()->student()->inProgress()->create();
        $coach = User::factory()->coach()->inProgress()->create();
        $room = $this->createChatRoom($sender, [$coach]);

        $senderMember = ChatMember::where('chat_room_id', $room->id)
            ->where('user_id', $sender->id)
            ->firstOrFail();

        $message = app(StoreMessageAction::class)($sender, $room, ['body' => 'こんにちは']);

        $this->assertDatabaseHas('chat_messages', [
            'id' => $message->id,
            'chat_room_id' => $room->id,
            'sender_user_id' => $sender->id,
            'body' => 'こんにちは',
        ]);

        $this->assertNotNull($senderMember->fresh()->last_read_at);

        Event::assertDispatched(ChatMessageSent::class);
    }

    public function test_signature_is_user_chat_room_array(): void
    {
        $reflection = new \ReflectionMethod(StoreMessageAction::class, '__invoke');
        $params = $reflection->getParameters();

        $this->assertCount(3, $params);
        $this->assertSame(User::class, $params[0]->getType()?->getName());
        $this->assertSame(ChatRoom::class, $params[1]->getType()?->getName());
        $this->assertSame('array', $params[2]->getType()?->getName());
    }

    public function test_sends_notification_to_other_active_members(): void
    {
        Notification::fake();

        $sender = User::factory()->student()->inProgress()->create();
        $coach = User::factory()->coach()->inProgress()->create();
        $room = $this->createChatRoom($sender, [$coach]);

        app(StoreMessageAction::class)($sender, $room, ['body' => 'こんにちは']);

        Notification::assertSentTo(
            $coach,
            BusinessNotification::class,
            function (BusinessNotification $notification) {
                $data = $notification->toDatabase(new \stdClass());

                return $data['type'] === NotificationType::ChatMessageReceived->value;
            }
        );
    }

    public function test_does_not_send_notification_to_sender(): void
    {
        Notification::fake();

        $sender = User::factory()->student()->inProgress()->create();
        $coach = User::factory()->coach()->inProgress()->create();
        $room = $this->createChatRoom($sender, [$coach]);

        app(StoreMessageAction::class)($sender, $room, ['body' => 'こんにちは']);

        Notification::assertNotSentTo($sender, BusinessNotification::class);
    }

    public function test_does_not_send_notification_to_withdrawn_member(): void
    {
        Notification::fake();

        $sender = User::factory()->student()->inProgress()->create();
        $withdrawnCoach = User::factory()->coach()->create([
            'status' => UserStatus::Withdrawn,
        ]);

        $room = $this->createChatRoom($sender, [$withdrawnCoach]);

        app(StoreMessageAction::class)($sender, $room, ['body' => 'こんにちは']);

        Notification::assertNotSentTo(
            $withdrawnCoach,
            BusinessNotification::class
        );
    }

    public function test_notification_contains_chat_room_url(): void
    {
        Notification::fake();

        $sender = User::factory()->student()->inProgress()->create();
        $coach = User::factory()->coach()->inProgress()->create();
        $room = $this->createChatRoom($sender, [$coach]);

        app(StoreMessageAction::class)($sender, $room, ['body' => 'こんにちは']);

        Notification::assertSentTo(
            $coach,
            BusinessNotification::class,
            function (BusinessNotification $notification) use ($room) {
                $data = $notification->toDatabase(new \stdClass());

                return $data['action_url'] === route('chat.show', $room);
            }
        );
    }

    /**
     * テスト用のチャットルームと参加者を作成する。
     *
     * @param array<User> $recipients
     */
    private function createChatRoom(User $sender, array $recipients): ChatRoom
    {
        $enrollment = Enrollment::factory()->for($sender)->create();
        $room = ChatRoom::factory()->for($enrollment)->create();

        ChatMember::factory()->create([
            'chat_room_id' => $room->id,
            'user_id' => $sender->id,
        ]);

        foreach ($recipients as $recipient) {
            ChatMember::factory()->create([
                'chat_room_id' => $room->id,
                'user_id' => $recipient->id,
            ]);
        }

        return $room;
    }
}
