<?php

namespace App\Notifications;

class DisputeResolved extends AuctionNotification
{
    public function __construct(int $auctionId, string $title, public readonly bool $refunded)
    {
        parent::__construct($auctionId, $title);
    }

    protected function message(): array
    {
        return $this->refunded
            ? ['The dispute on :title was resolved with a refund.', ['title' => $this->title]]
            : ['The dispute on :title was closed without a refund.', ['title' => $this->title]];
    }
}
