<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Safety net for lazy closing (opening an ended auction closes it too).
Schedule::command('auctions:close')->everyMinute()->withoutOverlapping()->onOneServer();
Schedule::command('auctions:remind')->everyMinute()->withoutOverlapping()->onOneServer();
