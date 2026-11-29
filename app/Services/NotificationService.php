<?php

namespace App\Services;

use App\Interfaces\NotificationServiceInterface;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;

class NotificationService implements NotificationServiceInterface
{
    public function forBell(int $userId, int $limit = 10): array
    {
        $user = User::query()->findOrFail($userId);

        $latest = $user->notifications()->limit($limit)->get()
            ->map(fn (DatabaseNotification $n) => [
                'id' => (string) $n->id,
                // Rendered in the reader's language (older rows kept a ready-made message).
                'message' => isset($n->data['key'])
                    ? __((string) $n->data['key'], (array) ($n->data['replace'] ?? []))
                    : (string) ($n->data['message'] ?? ''),
                'url' => route('auctions.show', (int) ($n->data['auction_id'] ?? 0), false),
                'read' => $n->read_at !== null,
                'created_at' => $n->created_at?->toIso8601String(),
            ])->all();

        return [
            'unread' => $user->unreadNotifications()->count(),
            'latest' => array_values($latest),
        ];
    }

    public function markAllRead(int $userId): void
    {
        User::query()->findOrFail($userId)->unreadNotifications()->update(['read_at' => now()]);
    }
}
