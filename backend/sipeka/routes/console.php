<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\SpkService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('spk:finalize-due', function (SpkService $spk) {
    $spk->finalisasiPeriodeYangJatuhTempo();
    $this->info('Pemeriksaan finalisasi SPK selesai.');
})->purpose('Finalisasi otomatis hasil SPK untuk triwulan yang telah berakhir');

// Jalankan melalui scheduler Laravel di server. Endpoint ranking juga melakukan
// pemeriksaan yang sama sebagai cadangan bila scheduler belum berjalan.
Schedule::command('spk:finalize-due')->dailyAt('00:10')->timezone('Asia/Makassar');
