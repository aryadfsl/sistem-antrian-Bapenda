<?php

namespace Database\Seeders;

use App\Models\Loket;
use App\Models\Setting;
use App\Models\User;
use App\Services\TvDisplayService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $lokets = collect(range(1, 5))->mapWithKeys(function (int $nomor) {
            $loket = Loket::query()->updateOrCreate(
                ['nomor' => $nomor],
                ['nama' => "Loket {$nomor}", 'jenis_loket' => Loket::JENIS_UMUM, 'is_active' => true],
            );

            return [$nomor => $loket];
        });

        $bphtbLoket = Loket::query()->updateOrCreate(
            ['nomor' => 6],
            ['nama' => 'Loket BPHTB', 'jenis_loket' => Loket::JENIS_BPHTB, 'is_active' => true],
        );

        User::query()->updateOrCreate(['username' => 'admin'], [
            'name' => 'Administrator',
            'email' => 'admin@bapenda.local',
            'role' => 'admin',
            'loket_id' => null,
            'is_active' => true,
            'password' => Hash::make('admin123'),
        ]);

        foreach (range(1, 5) as $nomor) {
            User::query()->updateOrCreate(['loket_id' => $lokets[$nomor]->id, 'role' => 'petugas'], [
                'name' => "Petugas Loket {$nomor}",
                'email' => "loket{$nomor}@bapenda.local",
                'username' => "loket{$nomor}",
                'role' => 'petugas',
                'loket_id' => $lokets[$nomor]->id,
                'is_active' => true,
                'password' => Hash::make('admin123'),
            ]);
        }

        User::query()->updateOrCreate(['loket_id' => $bphtbLoket->id, 'role' => 'petugas'], [
            'name' => 'Petugas Loket BPHTB',
            'email' => 'bphtb@bapenda.local',
            'username' => 'bphtb',
            'role' => 'petugas',
            'loket_id' => $bphtbLoket->id,
            'is_active' => true,
            'password' => Hash::make('admin123'),
        ]);

        foreach ([
            'nama_instansi' => 'Bapenda Kota Bandung',
            'prefix_antrian' => 'A',
            'base_url_sistem' => config('app.url'),
        ] as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Setting::query()->firstOrCreate(['key' => 'tv_video'], ['value' => null]);
        Setting::query()->firstOrCreate(['key' => 'running_text'], ['value' => TvDisplayService::DEFAULT_RUNNING_TEXT]);
    }
}
