<?php

use App\Models\Auction;
use App\Models\Question;
use App\Models\User;
use App\Notifications\QuestionAnswered;
use App\Notifications\QuestionAsked;
use Inertia\Testing\AssertableInertia as Assert;

function ask(Auction $auction, User $user, string $body)
{
    return test()->actingAs($user)->post(route('auctions.questions.store', $auction->id), ['body' => $body]);
}

test('a buyer asks, the seller is told and answers, the buyer is told', function () {
    $auction = Auction::factory()->open()->create();
    $buyer = User::factory()->create();

    ask($auction, $buyer, 'Are both keys included?')->assertSessionHasNoErrors();
    expect($auction->seller->fresh()->notifications->pluck('type')->all())->toBe([QuestionAsked::class]);

    $this->actingAs($auction->seller)->post(route('questions.answer', Question::sole()->id), ['answer' => 'Yes, two keys and the service book.'])
        ->assertSessionHasNoErrors();

    expect(Question::sole()->answer)->toBe('Yes, two keys and the service book.')
        ->and($buyer->fresh()->notifications->pluck('type')->all())->toBe([QuestionAnswered::class]);
});

test('answered questions come first and nobody sees who asked', function () {
    $auction = Auction::factory()->open()->create();
    [$a, $b] = User::factory()->count(2)->create();
    ask($auction, $a, 'First question?');
    ask($auction, $b, 'Second question?');
    $this->actingAs($auction->seller)->post(route('questions.answer', Question::query()->where('body', 'Second question?')->value('id')), ['answer' => 'Answer.']);

    $page = $this->get(route('auctions.show', $auction->id))->assertInertia(fn (Assert $p) => $p
        ->where('questions.0.body', 'Second question?')->where('questions.0.answer', 'Answer.')
        ->where('questions.1.body', 'First question?')->where('questions.1.answer', null)
        ->missing('questions.0.user_id'));
    expect($page->getContent())->not->toContain($a->name)->not->toContain($b->name);
});

test('the seller cannot ask; only the seller answers, once; guests are sent to log in', function () {
    $auction = Auction::factory()->open()->create();
    $buyer = User::factory()->create();

    $this->post(route('auctions.questions.store', $auction->id), ['body' => 'Hi?'])->assertRedirect(route('login'));
    ask($auction, $auction->seller, 'Mine?')->assertSessionHasErrors(['body' => 'You can\'t ask about your own car.']);

    ask($auction, $buyer, 'Service history?');
    $question = Question::sole();
    $this->actingAs($buyer)->post(route('questions.answer', $question->id), ['answer' => 'Me'])->assertForbidden();
    $this->actingAs($auction->seller)->post(route('questions.answer', $question->id), ['answer' => 'Full.']);
    $this->actingAs($auction->seller)->post(route('questions.answer', $question->id), ['answer' => 'Changed.'])
        ->assertSessionHasErrors(['answer' => 'This question is already answered.']);
});

test('questions are short plain text and only while the auction runs', function () {
    $auction = Auction::factory()->open()->create();
    $buyer = User::factory()->create();

    ask($auction, $buyer, '')->assertSessionHasErrors('body');
    ask($auction, $buyer, str_repeat('a', 501))->assertSessionHasErrors('body');

    $this->travelTo($auction->ends_at->addMinute());
    ask($auction, $buyer, 'Too late?')->assertSessionHasErrors(['body' => 'This auction has ended.']);
});
