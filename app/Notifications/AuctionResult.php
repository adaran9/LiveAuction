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

    protected function message(): string
    {
        return $this->soldFor === null
            ? __(':title ended without a sale.', ['title' => $this->title])
            : __(':title sold for :amount.', ['title' => $this->title, 'amount' => self::dollars($this->soldFor)]);
    }
}
