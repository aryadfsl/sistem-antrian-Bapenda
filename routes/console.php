<?php

use App\Models\Setting;
use App\Services\QueueService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Command\Command;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('queue:reset-scheduled', function () {
    $resetTime = '23:59';

    $now = now('Asia/Jakarta');
    $currentTime = $now->format('H:i');

    if ($currentTime >= $resetTime) {
        $resetDate = $now->toDateString();
    } elseif ($currentTime <= '06:00') {
        $resetDate = $now->copy()->subDay()->toDateString();
    } else {
        $this->info("Belum waktunya reset antrean. Jadwal hari ini: {$resetTime} WIB.");

        return Command::SUCCESS;
    }

    if (Setting::value('queue_reset_last_date') === $resetDate) {
        $this->info("Reset antrean untuk {$resetDate} sudah pernah dijalankan.");

        return Command::SUCCESS;
    }

    $count = app(QueueService::class)->resetDate($resetDate);

    if ($count > 0) {
        Setting::query()->updateOrCreate(
            ['key' => 'queue_reset_last_date'],
            ['value' => $resetDate],
        );
    }

    $this->info("Reset antrean otomatis {$resetDate} selesai. {$count} antrean aktif dipindahkan ke riwayat.");

    return Command::SUCCESS;
})->purpose('Reset antrean aktif otomatis pukul 23:59 WIB');
