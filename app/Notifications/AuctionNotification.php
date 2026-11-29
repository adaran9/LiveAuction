<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * In-app (database) notification about one auction. The payload names no other user.
 */
abstract class AuctionNotification extends Notification
{
    public function __construct(
        public readonly int $auctionId,
        public readonly string $title,
    ) {}

    /**
     * Translation key (English text) and its replacements.
     *
     * @return array{0: string, 1: array<string, string>}
     */
    abstract protected function message(): array;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Stored as a key + replacements so every reader sees it in their own language.
     *
     * @return array{auction_id: int, title: string, key: string, replace: array<string, string>}
     */
    public function toArray(object $notifiable): array
    {
        [$key, $replace] = $this->message();

        return [
            'auction_id' => $this->auctionId,
            'title' => $this->title,
            'key' => $key,
            'replace' => $replace,
        ];
    }

    protected static function dollars(int $cents): string
    {
        return '$'.number_format(intdiv($cents, 100));
    }
}
