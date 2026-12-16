<?php

namespace Tests\Feature;

use App\Models\Antrian;
use App\Models\Loket;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class QueueResetSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_can_save_queue_reset_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->put(route('admin.queue-settings.update'), [
            'queue_reset_mode' => 'automatic',
            'queue_reset_time' => '18:30',
        ]);

        $response->assertRedirect();
        $this->assertSame('automatic', Setting::value('queue_reset_mode'));
        $this->assertSame('18:30', Setting::value('queue_reset_time'));
    }

    public function test_queue_settings_are_available_on_settings_page(): void
    {
        Setting::query()->create(['key' => 'queue_reset_mode', 'value' => 'automatic']);
        Setting::query()->create(['key' => 'queue_reset_time', 'value' => '19:15']);

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.settings.edit'));

        $response->assertOk();
        $response->assertSee('Reset Antrean');
        $response->assertSee('Kembali ke Pengaturan');
        $response->assertSee('Dashboard');
        $response->assertSee('Pengaturan');
        $response->assertSee('Simpan Pengaturan');
        $response->assertSee('Reset Nomor Antrean Manual');
        $response->assertSee('19:15');
    }

    public function test_old_queue_settings_page_redirects_to_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.queue-settings.edit'));

        $response->assertRedirect(route('admin.settings.edit'));
    }

    public function test_manual_reset_moves_active_queues_to_history_and_clears_queue_table(): void
    {
        Carbon::setTestNow('2026-07-29 10:00:00');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->createQueue('A001', 1, Loket::JENIS_UMUM);
        $this->createQueue('B001', 1, Loket::JENIS_BPHTB);

        $response = $this->actingAs($admin)->post(route('admin.queue-settings.reset'));

        $response->assertRedirect();
        $this->assertDatabaseCount('antrians', 0);
        $this->assertDatabaseHas('riwayat_antrian', ['nomor' => 'A001']);
        $this->assertDatabaseHas('riwayat_antrian', ['nomor' => 'B001']);
        $this->assertSame('2026-07-29', Setting::value('queue_reset_last_date'));
    }

    public function test_dashboard_uses_active_queue_for_today_stats_and_history_for_charts_after_reset(): void
    {
        Carbon::setTestNow('2026-07-29 10:00:00');

        $admin = User::factory()->create(['role' => 'admin']);

        Carbon::setTestNow('2026-07-28 10:00:00');
        $this->createQueue('A099', 99, Loket::JENIS_UMUM);
        $this->actingAs($admin)->post(route('admin.queue-settings.reset'));

        Carbon::setTestNow('2026-07-29 10:00:00');
        $this->createQueue('A001', 1, Loket::JENIS_UMUM);
        $this->createQueue('B001', 1, Loket::JENIS_BPHTB);

        $this->actingAs($admin)->post(route('admin.queue-settings.reset'));

        $response = $this
            ->actingAs($admin)
            ->getJson(route('admin.dashboard'));

        $response->assertOk();
        $dashboard = $response->json();

        $this->assertSame(0, data_get($dashboard, 'stats.totalHariIni'));
        $this->assertSame(0, data_get($dashboard, 'stats.menunggu'));
        $this->assertSame(0, data_get($dashboard, 'stats.dipanggil'));
        $this->assertSame(0, data_get($dashboard, 'stats.skip'));
        $this->assertSame(0, data_get($dashboard, 'stats.selesai'));
        $this->assertSame(0, data_get($dashboard, 'stats.chart.'.Antrian::MENUNGGU));

        $weeklyItems = collect(data_get($dashboard, 'periods.7d.items'));
        $this->assertSame(1, $weeklyItems->firstWhere('date', '2026-07-28')['value']);
        $this->assertSame(2, $weeklyItems->firstWhere('date', '2026-07-29')['value']);

        $monthlyItems = collect(data_get($dashboard, 'rollingMonths.items'));
        $this->assertSame(3, $monthlyItems->firstWhere('month_key', '2026-07')['value']);
    }

    public function test_dashboard_loket_activity_uses_dynamic_lokets_and_today_finished_counts(): void
    {
        Carbon::setTestNow('2026-07-29 10:00:00');

        $admin = User::factory()->create(['role' => 'admin']);
        $loketOne = Loket::query()->create([
            'nama' => 'Loket 1',
            'nomor' => 1,
            'jenis_loket' => Loket::JENIS_UMUM,
            'is_active' => true,
        ]);
        $loketTwo = Loket::query()->create([
            'nama' => 'Loket 2',
            'nomor' => 2,
            'jenis_loket' => Loket::JENIS_UMUM,
            'is_active' => true,
        ]);
        $bphtb = Loket::query()->create([
            'nama' => 'BPHTB',
            'nomor' => 6,
            'jenis_loket' => Loket::JENIS_BPHTB,
            'is_active' => true,
        ]);

        $this->createFinishedQueue('A001', 1, $loketOne);
        $this->createFinishedQueue('A002', 2, $loketOne);
        $this->createFinishedQueue('A003', 3, $loketTwo);
        $this->createQueue('B001', 1, Loket::JENIS_BPHTB);

        $response = $this
            ->actingAs($admin)
            ->getJson(route('admin.dashboard'));

        $response->assertOk();

        $lokets = collect($response->json('lokets'));

        $this->assertSame(['Loket 1', 'Loket 2', 'BPHTB'], $lokets->pluck('label')->all());
        $this->assertSame(2, $lokets->firstWhere('id', $loketOne->id)['value']);
        $this->assertSame(1, $lokets->firstWhere('id', $loketTwo->id)['value']);
        $this->assertSame(0, $lokets->firstWhere('id', $bphtb->id)['value']);
    }

    public function test_scheduled_reset_runs_once_at_2359_wib(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-29 23:59:00', 'Asia/Jakarta'));

        Setting::query()->create(['key' => 'queue_reset_mode', 'value' => 'automatic']);
        Setting::query()->create(['key' => 'queue_reset_time', 'value' => '23:59']);
        $this->createQueue('A001', 1, Loket::JENIS_UMUM);

        $this->artisan('queue:reset-scheduled')
            ->expectsOutput('Reset antrean otomatis 2026-07-29 selesai. 1 antrean aktif dipindahkan ke riwayat.')
            ->assertSuccessful();

        $this->assertDatabaseCount('antrians', 0);
        $this->assertDatabaseHas('riwayat_antrian', ['nomor' => 'A001']);
        $this->assertSame('2026-07-29', Setting::value('queue_reset_last_date'));

        $this->createQueue('A001', 1, Loket::JENIS_UMUM);

        $this->artisan('queue:reset-scheduled')
            ->expectsOutput('Reset antrean untuk 2026-07-29 sudah pernah dijalankan.')
            ->assertSuccessful();

        $this->assertDatabaseCount('antrians', 1);
    }

    public function test_scheduled_reset_does_not_run_before_2359_and_can_catch_up_after_restart(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-29 23:58:00', 'Asia/Jakarta'));

        Setting::query()->create(['key' => 'queue_reset_mode', 'value' => 'automatic']);
        Setting::query()->create(['key' => 'queue_reset_time', 'value' => '23:59']);
        $this->createQueue('A001', 1, Loket::JENIS_UMUM);

        $this->artisan('queue:reset-scheduled')
            ->expectsOutput('Belum waktunya reset antrean. Jadwal hari ini: 23:59 WIB.')
            ->assertSuccessful();

        $this->assertDatabaseCount('antrians', 1);

        Carbon::setTestNow(Carbon::parse('2026-07-30 00:05:00', 'Asia/Jakarta'));

        $this->artisan('queue:reset-scheduled')
            ->expectsOutput('Reset antrean otomatis 2026-07-29 selesai. 1 antrean aktif dipindahkan ke riwayat.')
            ->assertSuccessful();

        $this->assertDatabaseCount('antrians', 0);
        $this->assertDatabaseHas('riwayat_antrian', ['nomor' => 'A001']);
        $this->assertSame('2026-07-29', Setting::value('queue_reset_last_date'));
    }

    private function createQueue(string $nomor, int $urutan, string $jenisLoket): Antrian
    {
        return Antrian::query()->create([
            'nomor' => $nomor,
            'urutan' => $urutan,
            'tanggal' => today(),
            'jenis_loket' => $jenisLoket,
            'status' => Antrian::MENUNGGU,
            'nama_lengkap' => 'Budi',
            'jenis_layanan' => $jenisLoket === Loket::JENIS_BPHTB ? 'BPHTB' : 'PBB',
            'keperluan' => 'Pengujian',
        ]);
    }

    private function createFinishedQueue(string $nomor, int $urutan, Loket $loket): Antrian
    {
        return Antrian::query()->create([
            'nomor' => $nomor,
            'urutan' => $urutan,
            'tanggal' => today(),
            'jenis_loket' => $loket->jenis_loket,
            'status' => Antrian::SELESAI,
            'loket_id' => $loket->id,
            'nama_lengkap' => 'Budi',
            'jenis_layanan' => $loket->jenis_loket === Loket::JENIS_BPHTB ? 'BPHTB' : 'PBB',
            'keperluan' => 'Pengujian',
            'selesai_at' => now(),
        ]);
    }
}
