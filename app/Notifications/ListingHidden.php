<?php

namespace App\Notifications;

class ListingHidden extends AuctionNotification
{
    public function __construct(int $auctionId, string $title, public readonly string $reason)
    {
        parent::__construct($auctionId, $title);
    }

    protected function message(): array
    {
        return [':title was hidden by our team: :reason', ['title' => $this->title, 'reason' => $this->reason]];
    }
}
