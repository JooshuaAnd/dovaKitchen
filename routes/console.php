<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Kampanye CRM Mingguan Otomatis ke Pelanggan Aktif
Schedule::command('crm:send-automated-campaigns')->daily();
