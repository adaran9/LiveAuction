<?php

namespace App\Notifications;

class OfferReceived extends AuctionNotification
{
    public function __construct(int $auctionId, string $title, public readonly int $amount)
    {
        parent::__construct($auctionId, $title);
    }

    protected function message(): array
    {
        return ['New offer of :amount for :title. You have until the 24 hours end to answer.', ['title' => $this->title, 'amount' => self::dollars($this->amount)]];
    }
}
