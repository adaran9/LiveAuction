<?php

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

uses(TestCase::class);

/*
 * Two real PHP processes bid the same amount on a file database at the same instant.
 * Exactly one must win. RefreshDatabase is not used: the processes need committed data.
 */
test('two simultaneous bids at the same amount cannot both win', function () {
    $file = storage_path('framework/testing-concurrency.sqlite');
    @unlink($file);
    touch($file);
    config(['database.connections.sqlite.database' => $file]);
    DB::purge('sqlite');
    Artisan::call('migrate', ['--force' => true]);

    $auction = Auction::factory()->open()->create(['starting_price' => 1_000_000, 'min_increment' => 10_000]);
    [$a, $b] = User::factory()->count(2)->create();
    $at = microtime(true) + 3.0;

    $code = fn (int $userId) => 'time_sleep_until('.$at.'); try { app(App\Interfaces\BidServiceInterface::class)->placeBid('
        .$auction->id.', '.$userId.', 1000000); echo "won"; } catch (Illuminate\Validation\ValidationException $e) { echo "rejected"; }';

    try {
        $results = Process::pool(fn (Pool $pool) => [
            $pool->path(base_path())->env(['DB_DATABASE' => $file, 'BROADCAST_CONNECTION' => 'null'])->command(['php', 'artisan', 'tinker', '--execute', $code($a->id)]),
            $pool->path(base_path())->env(['DB_DATABASE' => $file, 'BROADCAST_CONNECTION' => 'null'])->command(['php', 'artisan', 'tinker', '--execute', $code($b->id)]),
        ])->start()->wait();

        $outcomes = collect($results)->map(fn ($r) => trim($r->output()).trim($r->errorOutput()))->sort()->values()->all();

        expect($outcomes)->toBe(['rejected', 'won'])
            ->and(Bid::count())->toBe(1)
            ->and($auction->fresh()->current_price)->toBe(1_000_000);
    } finally {
        DB::purge('sqlite');
        @unlink($file);
        @unlink($file.'-wal');
        @unlink($file.'-shm');
    }
})->group('concurrency');
