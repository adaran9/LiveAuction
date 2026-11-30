<?php

use App\Models\Auction;
use App\Models\Payment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function admin(): User
{
    return User::factory()->create(['is_admin' => true]);
}

test('only admins reach the admin area', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs(admin())->get(route('admin.dashboard'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('admin/Dashboard'));
});

test('the dashboard counts sales, volume and what the platform earned', function () {
    $winner = User::factory()->create();
    wonBy($winner, 1_000_000);
    $this->actingAs($winner)->post(route('payments.pay', Payment::sole()->id), card());
    wonBy(User::factory()->create(), 2_000_000); // won, not paid yet
    Auction::factory()->open()->count(2)->create();

    $this->actingAs(admin())->get(route('admin.dashboard'))->assertInertia(fn (Assert $p) => $p
        ->where('stats.sold', 1)
        ->where('stats.volume', 1_000_000)
        // 5% commission ($500) + $99 auction fee on the paid car.
        ->where('stats.earned', 59_900)
        ->where('stats.awaitingPayment', 1)
        ->where('stats.live', 2)
        ->has('stats.users'));
});

test('an admin blocks a user: they cannot log in and their listings leave the catalogue', function () {
    $seller = User::factory()->create(['email' => 'bad@example.com']);
    Auction::factory()->open()->create(['seller_id' => $seller->id, 'title' => 'Hidden car']);
    Auction::factory()->open()->create(['title' => 'Visible car']);

    $this->actingAs(admin())->post(route('admin.users.block', $seller->id), ['reason' => 'Fake listings'])->assertSessionHasNoErrors();
    expect($seller->fresh()->blocked_at)->not->toBeNull()->and($seller->fresh()->blocked_reason)->toBe('Fake listings');

    $this->app['auth']->forgetGuards();
    $this->post(route('login.store'), ['email' => 'bad@example.com', 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'This account is blocked.']);
    $this->assertGuest();
    expect(catalogue())->toBe(['Visible car']);
});

test('a blocked user who is still logged in is signed out on the next request', function () {
    $user = User::factory()->create(['blocked_at' => now()]);

    $this->actingAs($user)->get(route('auctions.index'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('unblocking restores the account; admins cannot block themselves or other admins', function () {
    $admin = admin();
    $user = User::factory()->create(['blocked_at' => now(), 'blocked_reason' => 'x']);

    $this->actingAs($admin)->post(route('admin.users.unblock', $user->id))->assertSessionHasNoErrors();
    expect($user->fresh()->blocked_at)->toBeNull();

    $this->actingAs($admin)->post(route('admin.users.block', $admin->id), ['reason' => 'oops'])->assertSessionHasErrors('user');
    $this->actingAs($admin)->post(route('admin.users.block', admin()->id), ['reason' => 'oops'])->assertSessionHasErrors('user');
});

test('the users list searches by name or email and never shows passwords', function () {
    User::factory()->create(['name' => 'Ana Pop', 'email' => 'ana@example.com']);
    User::factory()->create(['name' => 'Ion Ionescu']);

    $page = $this->actingAs(admin())->get(route('admin.users', ['q' => 'ana']))
        ->assertInertia(fn (Assert $p) => $p->component('admin/Users')->has('users.data', 1)->where('users.data.0.email', 'ana@example.com'));
    expect($page->getContent())->not->toContain('password');
});
