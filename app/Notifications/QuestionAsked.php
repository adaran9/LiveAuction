<?php

namespace App\Notifications;

class QuestionAsked extends AuctionNotification
{
    protected function message(): array
    {
        return ['A buyer asked a question about :title.', ['title' => $this->title]];
    }
}
