<?php

namespace App\Console\Commands;

use App\Interfaces\AuctionServiceInterface;
use App\Interfaces\BillingServiceInterface;
use Illuminate\Console\Command;

class CloseAuctions extends Command
{
    protected $signature = 'auctions:close';

    protected $description = 'Close ended auctions: record winners and broadcast the results';

    public function handle(AuctionServiceInterface $auctions, BillingServiceInterface $billing): int
    {
        $closed = $auctions->closeExpired();
        // Same minute tick: accounts past 3 overdue payments lose their guarantee.
        $billing->forfeitOverdue();

        $this->info("Closed {$closed} ".($closed === 1 ? 'auction' : 'auctions').'.');

        return self::SUCCESS;
    }
}
