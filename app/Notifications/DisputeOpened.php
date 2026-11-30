<?php

namespace App\Notifications;

class DisputeOpened extends AuctionNotification
{
    protected function message(): array
    {
        return ['The buyer of :title opened a dispute. Our team will contact you.', ['title' => $this->title]];
    }
}
