<?php

namespace App\Notifications;

class WatchedEndingSoon extends AuctionNotification
{
    protected function message(): string
    {
        return __(':title ends in less than 15 minutes.', ['title' => $this->title]);
    }
}
