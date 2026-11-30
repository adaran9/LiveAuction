<?php

namespace App\Services;

use App\Interfaces\QuestionServiceInterface;
use App\Models\Auction;
use App\Models\Question;
use App\Models\User;
use App\Notifications\QuestionAnswered;
use App\Notifications\QuestionAsked;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class QuestionService implements QuestionServiceInterface
{
    public function forAuction(int $auctionId): array
    {
        return array_values(Question::query()->where('auction_id', $auctionId)
            ->orderByRaw('answered_at IS NULL')->orderByDesc('answered_at')->orderByDesc('id')
            ->get()->map(fn (Question $q) => [
                'id' => $q->id,
                'body' => $q->body,
                'answer' => $q->answer,
                'asked_at' => $q->created_at?->toIso8601String(),
                'answered_at' => $q->answered_at?->toIso8601String(),
            ])->all());
    }

    public function ask(int $auctionId, int $userId, string $body): void
    {
        $auction = Auction::query()->findOrFail($auctionId);
        $fail = fn (string $message) => ValidationException::withMessages(['body' => __($message)]);

        if ($auction->seller_id === $userId) {
            throw $fail("You can't ask about your own car.");
        }
        if ($auction->closed_at !== null || ! $auction->ends_at->isFuture()) {
            throw $fail('This auction has ended.');
        }

        Question::query()->create(['auction_id' => $auctionId, 'user_id' => $userId, 'body' => $body]);
        $auction->seller?->notify(new QuestionAsked($auction->id, $auction->title));
    }

    public function answer(int $questionId, int $userId, string $answer): void
    {
        $question = Question::query()->findOrFail($questionId);
        $auction = Auction::query()->findOrFail($question->auction_id);

        if ($auction->seller_id !== $userId) {
            throw new AuthorizationException;
        }

        // Guarded: an answer is final, so buyers can rely on it.
        $answered = Question::query()->whereKey($questionId)->whereNull('answered_at')
            ->update(['answer' => $answer, 'answered_at' => now(), 'updated_at' => now()]);

        if ($answered === 0) {
            throw ValidationException::withMessages(['answer' => __('This question is already answered.')]);
        }

        if ($question->user_id !== null) {
            User::query()->find($question->user_id)?->notify(new QuestionAnswered($auction->id, $auction->title));
        }
    }
}
