<?php

namespace App\Notifications;

class PaymentReceived extends AuctionNotification
{
    public function __construct(int $auctionId, string $title, public readonly int $amount)
    {
        parent::__construct($auctionId, $title);
    }

    protected function message(): array
    {
        return [':title has been paid (:amount).', ['title' => $this->title, 'amount' => self::dollars($this->amount)]];
    }
}
