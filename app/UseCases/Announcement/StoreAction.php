<?php

declare(strict_types=1);

namespace App\UseCases\Announcement;

use App\Enums\AnnouncementTargetType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Announcement;
use App\Models\User;
use App\Notifications\AdminAnnouncementNotification;
use App\Exceptions\Announcement\AnnouncementRecipientsEmptyException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Throwable;

final class StoreAction
{
    public function __invoke(User $admin, array $validated): Announcement
    {
        [$announcement, $recipients] = DB::transaction(
            function () use ($admin, $validated): array {
                $recipients = $this->resolveRecipients($validated);

                if ($recipients->isEmpty()) {
                    throw new AnnouncementRecipientsEmptyException();
                }

                $announcement = Announcement::query()->create([
                    'created_by_user_id' => $admin->id,
                    'title' => $validated['title'],
                    'body' => $validated['body'],
                    'target_type' => $validated['target_type'],
                    'target_certification_id' => $validated['target_certification_id'] ?? null,
                    'target_user_id' => $validated['target_user_id'] ?? null,
                    'dispatched_count' => $recipients->count(),
                    'dispatched_at' => now(),
                ]);

                return [$announcement, $recipients];
            },
        );

        foreach ($recipients as $recipient) {
            $notification = new AdminAnnouncementNotification($announcement);

            foreach (['database', 'mail'] as $channel) {
                try {
                    Notification::sendNow(
                        $recipient,
                        $notification,
                        [$channel],
                    );
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        }

        return $announcement;
    }

    private function resolveRecipients(array $validated): Collection
    {
        $targetType = AnnouncementTargetType::from($validated['target_type']);

        return match ($targetType) {
            AnnouncementTargetType::AllStudents => User::query()
                ->where('role', UserRole::Student->value)
                ->where('status', '!=', UserStatus::Withdrawn->value)
                ->get(),

            AnnouncementTargetType::Certification => User::query()
                ->where('role', UserRole::Student->value)
                ->whereIn('status', [
                    UserStatus::InProgress->value,
                    UserStatus::Graduated->value,
                ])
                ->whereHas('enrollments', function ($query) use ($validated): void {
                    $query->where(
                        'certification_id',
                        $validated['target_certification_id'],
                    );
                })
                ->get(),

            AnnouncementTargetType::User => User::query()
                ->where('role', UserRole::Student->value)
                ->where('status', '!=', UserStatus::Withdrawn->value)
                ->where('id', $validated['target_user_id'])
                ->get(),
        };
    }
}
