<?php

namespace App\Console\Commands;

use App\Interfaces\AuctionServiceInterface;
use Illuminate\Console\Command;

class RemindEndingSoon extends Command
{
    protected $signature = 'auctions:remind';

    protected $description = 'Tell watchers which cars end within 15 minutes (once per auction)';

    public function handle(AuctionServiceInterface $auctions): int
    {
        $count = $auctions->remindEndingSoon();

        $this->info("Reminded watchers of {$count} ".($count === 1 ? 'auction' : 'auctions').'.');

        return self::SUCCESS;
    }
}
