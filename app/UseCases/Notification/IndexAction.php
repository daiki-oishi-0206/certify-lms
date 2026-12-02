<?php

declare(strict_types=1);

namespace App\UseCases\Notification;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class IndexAction
{
    public function __invoke(User $user, array $filters): LengthAwarePaginator
    {
        return $user->notifications()
            ->when(
                ($filters['tab'] ?? 'all') === 'unread',
                fn($query) => $query->whereNull('read_at'),
            )
            ->latest()
            ->paginate(20)
            ->withQueryString();
    }
}
