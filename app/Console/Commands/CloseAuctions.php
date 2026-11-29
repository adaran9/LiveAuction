<?php

namespace App\Console\Commands;

use App\Interfaces\AuctionServiceInterface;
use Illuminate\Console\Command;

class CloseAuctions extends Command
{
    protected $signature = 'auctions:close';

    protected $description = 'Close ended auctions: record winners and broadcast the results';

    public function handle(AuctionServiceInterface $auctions): int
    {
        $closed = $auctions->closeExpired();

        $this->info("Closed {$closed} ".($closed === 1 ? 'auction' : 'auctions').'.');

        return self::SUCCESS;
    }
}
