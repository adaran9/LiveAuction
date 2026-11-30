<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

/**
 * In-app notification about one auction (database + live broadcast). The payload names no other user.
 */
abstract class AuctionNotification extends Notification
{
    use Queueable;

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
        return ['database', 'broadcast'];
    }

    /**
     * Live ping on the reader's private channel; the bell then reloads the text from the
     * server in the reader's language. Broadcast through the queue, so a Reverb outage
     * never fails the bid that caused it.
     */
    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage(['auction_id' => $this->auctionId]);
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
