<?php

namespace App\Notifications;

class Outbid extends AuctionNotification
{
    public function __construct(int $auctionId, string $title, public readonly int $currentBid)
    {
        parent::__construct($auctionId, $title);
    }

    protected function message(): string
    {
        return __("You've been outbid on :title. Current bid :amount.", ['title' => $this->title, 'amount' => self::dollars($this->currentBid)]);
    }
}
