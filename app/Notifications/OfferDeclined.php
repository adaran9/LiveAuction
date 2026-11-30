<?php

namespace App\Notifications;

class OfferDeclined extends AuctionNotification
{
    public function __construct(int $auctionId, string $title, public readonly int $amount)
    {
        parent::__construct($auctionId, $title);
    }

    protected function message(): array
    {
        return ['Your offer of :amount for :title was declined.', ['title' => $this->title, 'amount' => self::dollars($this->amount)]];
    }
}
