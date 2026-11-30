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

test('two simultaneous buy-now clicks produce exactly one winner', function () {
    $file = storage_path('framework/testing-buynow.sqlite');
    @unlink($file);
    touch($file);
    config(['database.connections.sqlite.database' => $file]);
    DB::purge('sqlite');
    Artisan::call('migrate', ['--force' => true]);

    $auction = Auction::factory()->open()->create(['starting_price' => 1_000_000, 'buy_now_price' => 1_500_000]);
    [$a, $b] = User::factory()->count(2)->create();
    $at = microtime(true) + 3.0;

    $code = fn (int $userId) => 'time_sleep_until('.$at.'); try { app(App\Interfaces\BidServiceInterface::class)->buyNow('
        .$auction->id.', '.$userId.', 1500000, "4242424242424242", "RO"); echo "won"; } catch (Illuminate\Validation\ValidationException $e) { echo "rejected"; }';

    try {
        $results = Process::pool(fn (Pool $pool) => [
            $pool->path(base_path())->env(['DB_DATABASE' => $file, 'BROADCAST_CONNECTION' => 'null'])->command(['php', 'artisan', 'tinker', '--execute', $code($a->id)]),
            $pool->path(base_path())->env(['DB_DATABASE' => $file, 'BROADCAST_CONNECTION' => 'null'])->command(['php', 'artisan', 'tinker', '--execute', $code($b->id)]),
        ])->start()->wait();

        $outcomes = collect($results)->map(fn ($r) => trim($r->output()).trim($r->errorOutput()))->sort()->values()->all();
        $winner = $auction->fresh()->winner_id;

        expect($outcomes)->toBe(['rejected', 'won'])
            ->and(Bid::count())->toBe(1)
            ->and($winner)->toBeIn([$a->id, $b->id]);
    } finally {
        DB::purge('sqlite');
        foreach (['', '-wal', '-shm'] as $suffix) {
            @unlink($file.$suffix);
        }
    }
})->group('concurrency');
