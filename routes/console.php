<?php

use App\Console\Commands\MessengerPruneCommand;
use App\Console\Commands\PruneIdempotencyKeys;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(PruneIdempotencyKeys::class)->daily();
Schedule::command(MessengerPruneCommand::class)->daily();
