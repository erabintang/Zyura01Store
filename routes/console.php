<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Batalkan pesanan pending_payment yang lewat 24 jam dan kembalikan stoknya.
Schedule::command('zyura:expire-orders')
    ->everyTenMinutes()
    ->withoutOverlapping();
