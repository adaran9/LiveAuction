<?php

namespace App\Notifications;

class AuctionWon extends AuctionNotification
{
    public function __construct(int $auctionId, string $title, public readonly int $price)
    {
        parent::__construct($auctionId, $title);
    }

    protected function message(): array
    {
        return ['You won :title for :amount.', ['title' => $this->title, 'amount' => self::dollars($this->price)]];
    }
}
