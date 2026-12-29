<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Schedule::command('wallet:check')->daily()
    ->onFailure(fn () => Log::critical('Wallet check failed. Run "php artisan wallet:check".'));
