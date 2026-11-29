<?php

namespace App\Notifications;

/**
 * To the seller: sold (with the price) or ended without a sale.
 */
class AuctionResult extends AuctionNotification
{
    public function __construct(int $auctionId, string $title, public readonly ?int $soldFor)
    {
        parent::__construct($auctionId, $title);
    }

    protected function message(): array
    {
        return $this->soldFor === null
            ? [':title ended without a sale.', ['title' => $this->title]]
            : [':title sold for :amount.', ['title' => $this->title, 'amount' => self::dollars($this->soldFor)]];
    }
}
