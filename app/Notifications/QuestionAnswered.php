<?php

namespace App\Notifications;

class QuestionAnswered extends AuctionNotification
{
    protected function message(): array
    {
        return ['The seller answered your question about :title.', ['title' => $this->title]];
    }
}
