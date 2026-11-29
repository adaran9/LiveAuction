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

    abstract protected function message(): string;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{auction_id: int, title: string, message: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'auction_id' => $this->auctionId,
            'title' => $this->title,
            'message' => $this->message(),
        ];
    }

    protected static function dollars(int $cents): string
    {
        return '$'.number_format(intdiv($cents, 100));
    }
}
