<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Antrian;
use App\Models\Loket;
use App\Models\User;
use App\Services\FonnteService;
use App\Services\QueueService;
use App\Services\TvDisplayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class QueueServiceTest extends TestCase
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

    public function test_ticket_numbers_are_separated_between_umum_and_bphtb(): void
    {
        Carbon::setTestNow('2026-07-21 08:00:00');

        $queueService = app(QueueService::class);

        $firstUmum = $queueService->createTicket(['jenis_layanan' => 'Pajak Hotel']);
        $firstBphtb = $queueService->createTicket(['jenis_layanan' => 'BPHTB']);
        $secondUmum = $queueService->createTicket(['jenis_layanan' => 'Pajak Restoran']);
        $secondBphtb = $queueService->createTicket(['jenis_layanan' => 'BPHTB']);

        $this->assertSame('A001', $firstUmum->nomor);
        $this->assertSame('B001', $firstBphtb->nomor);
        $this->assertSame('A002', $secondUmum->nomor);
        $this->assertSame('B002', $secondBphtb->nomor);
        $this->assertSame(Loket::JENIS_UMUM, $firstUmum->jenis_loket);
        $this->assertSame(Loket::JENIS_BPHTB, $firstBphtb->jenis_loket);
    }

    public function test_service_options_are_limited_to_bapenda_services(): void
    {
        $this->assertSame([
            'Pajak Hotel',
            'Pajak Restoran',
            'Pajak Hiburan',
            'Pajak Parkir',
            'PBB',
            'Reklame',
            'PAT',
            'BPHTB',
            'Lainnya',
        ], Antrian::layananOptions());
    }

    public function test_ticket_numbers_reset_independently_each_day(): void
    {
        Carbon::setTestNow('2026-07-21 08:00:00');

        $queueService = app(QueueService::class);

        $queueService->createTicket(['jenis_layanan' => 'PBB']);
        $queueService->createTicket(['jenis_layanan' => 'BPHTB']);

        Carbon::setTestNow('2026-07-22 08:00:00');

        $this->assertSame('A001', $queueService->createTicket(['jenis_layanan' => 'Pajak Parkir'])->nomor);
        $this->assertSame('B001', $queueService->createTicket(['jenis_layanan' => 'BPHTB'])->nomor);
    }

    public function test_petugas_only_calls_queue_matching_loket_type(): void
    {
        Carbon::setTestNow('2026-07-21 08:00:00');

        $queueService = app(QueueService::class);

        $umumLoket = Loket::query()->create([
            'nama' => 'Loket 1',
            'nomor' => 1,
            'jenis_loket' => Loket::JENIS_UMUM,
            'is_active' => true,
        ]);
        $bphtbLoket = Loket::query()->create([
            'nama' => 'Loket BPHTB',
            'nomor' => 6,
            'jenis_loket' => Loket::JENIS_BPHTB,
            'is_active' => true,
        ]);
        $umumPetugas = User::factory()->create(['loket_id' => $umumLoket->id, 'role' => 'petugas']);
        $bphtbPetugas = User::factory()->create(['loket_id' => $bphtbLoket->id, 'role' => 'petugas']);

        $umum = $queueService->createTicket(['jenis_layanan' => 'PBB']);
        $bphtb = $queueService->createTicket(['jenis_layanan' => 'BPHTB']);

        $calledBphtb = $queueService->next($bphtbPetugas);
        $calledUmum = $queueService->next($umumPetugas);

        $this->assertSame($bphtb->id, $calledBphtb?->id);
        $this->assertSame($umum->id, $calledUmum?->id);
        $this->assertDatabaseHas('antrians', [
            'id' => $bphtb->id,
            'nomor' => 'B001',
            'loket_id' => $bphtbLoket->id,
            'status' => Antrian::DIPANGGIL,
        ]);
        $this->assertDatabaseHas('antrians', [
            'id' => $umum->id,
            'nomor' => 'A001',
            'loket_id' => $umumLoket->id,
            'status' => Antrian::DIPANGGIL,
        ]);
    }

    public function test_complete_finishes_active_queue_records_service_time_without_calling_following_queue(): void
    {
        Carbon::setTestNow('2026-07-21 08:00:00');

        $queueService = app(QueueService::class);
        $loket = Loket::query()->create([
            'nama' => 'Loket 1',
            'nomor' => 1,
            'jenis_loket' => Loket::JENIS_UMUM,
            'is_active' => true,
        ]);
        $petugas = User::factory()->create(['loket_id' => $loket->id, 'role' => 'petugas']);

        $first = $queueService->createTicket(['jenis_layanan' => 'PBB']);
        $second = $queueService->createTicket(['jenis_layanan' => 'Pajak Hotel']);

        $this->assertSame($first->id, $queueService->next($petugas)?->id);

        Carbon::setTestNow('2026-07-21 08:01:15');
        $started = $queueService->startService($petugas);

        $this->assertSame($first->id, $started?->id);
        $this->assertDatabaseHas('antrians', [
            'id' => $first->id,
            'status' => Antrian::SEDANG_DILAYANI,
            'service_started_at' => '2026-07-21 08:01:15',
        ]);

        Carbon::setTestNow('2026-07-21 08:02:00');
        $completed = $queueService->complete($petugas);

        $this->assertSame($first->id, $completed?->id);
        $this->assertDatabaseHas('antrians', [
            'id' => $first->id,
            'status' => Antrian::SELESAI,
            'service_started_at' => '2026-07-21 08:01:15',
            'service_finished_at' => '2026-07-21 08:02:00',
            'service_duration' => 45,
        ]);
        $this->assertDatabaseHas('antrians', [
            'id' => $second->id,
            'status' => Antrian::MENUNGGU,
            'loket_id' => null,
        ]);
        $this->assertDatabaseHas('riwayat_antrian', [
            'antrian_id' => $first->id,
            'status' => Antrian::SELESAI,
            'service_started_at' => '2026-07-21 08:01:15',
            'service_finished_at' => '2026-07-21 08:02:00',
            'service_duration' => 45,
        ]);

        Carbon::setTestNow('2026-07-21 08:02:30');
        $calledSecond = $queueService->next($petugas);

        $this->assertSame($second->id, $calledSecond?->id);
        $this->assertDatabaseHas('antrians', [
            'id' => $second->id,
            'status' => Antrian::DIPANGGIL,
            'loket_id' => $loket->id,
        ]);
    }

    public function test_next_dispatches_almost_called_whatsapp_for_next_waiting_queue_without_delay(): void
    {
        Carbon::setTestNow('2026-07-21 08:00:00');

        $queueService = app(QueueService::class);
        $loket = Loket::query()->create([
            'nama' => 'Loket 1',
            'nomor' => 1,
            'jenis_loket' => Loket::JENIS_UMUM,
            'is_active' => true,
        ]);
        $petugas = User::factory()->create(['loket_id' => $loket->id, 'role' => 'petugas']);

        $queueService->createTicket([
            'nama_lengkap' => 'Ani',
            'jenis_layanan' => 'PBB',
            'nomor_whatsapp' => '081111111111',
        ]);
        $nextWaiting = $queueService->createTicket([
            'nama_lengkap' => 'Budi',
            'jenis_layanan' => 'PBB',
            'nomor_whatsapp' => '081222222222',
        ]);

        $called = $queueService->next($petugas);

        $job = DB::table('jobs')->where('queue', 'whatsapp')->first();

        $this->assertSame('A001', $called?->nomor);
        $this->assertNotNull($job);
        $this->assertLessThanOrEqual(now()->timestamp, $job->available_at);
        $this->assertStringContainsString(str_replace('\\', '\\\\', SendWhatsAppMessage::class), $job->payload);
        $this->assertStringContainsString((string) $nextWaiting->id, $job->payload);
        $this->assertStringContainsString(SendWhatsAppMessage::TYPE_ALMOST_CALLED, $job->payload);
    }

    public function test_almost_called_whatsapp_is_queued_once_for_same_queue(): void
    {
        Carbon::setTestNow('2026-07-21 08:00:00');

        $antrian = app(QueueService::class)->createTicket([
            'nama_lengkap' => 'Budi',
            'jenis_layanan' => 'PBB',
            'nomor_whatsapp' => '081222222222',
        ]);

        $this->assertTrue(app(FonnteService::class)->queueAlmostCalledNotification($antrian));
        $this->assertTrue(app(FonnteService::class)->queueAlmostCalledNotification($antrian));

        $this->assertDatabaseCount('jobs', 1);
    }

    public function test_almost_called_job_marks_whatsapp_sent_after_fonnte_accepts_message(): void
    {
        config()->set('services.fonnte', [
            'base_url' => 'https://api.fonnte.com',
            'send_endpoint' => '/send',
            'token' => 'fonnte-token',
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true, 'detail' => 'success']),
        ]);

        $antrian = app(QueueService::class)->createTicket([
            'nama_lengkap' => 'Budi',
            'jenis_layanan' => 'PBB',
            'nomor_whatsapp' => '081222222222',
        ]);

        (new SendWhatsAppMessage($antrian->id, SendWhatsAppMessage::TYPE_ALMOST_CALLED))
            ->handle(app(FonnteService::class));

        $this->assertTrue($antrian->fresh()->almost_called_whatsapp_sent);
        Http::assertSent(function (Request $request) {
            return $request['target'] === app(FonnteService::class)->normalizePhone('081222222222')
                && str_contains((string) $request['message'], 'sebentar lagi akan dipanggil');
        });
    }

    public function test_umum_loket_cannot_call_bphtb_queue(): void
    {
        Carbon::setTestNow('2026-07-21 08:00:00');

        $queueService = app(QueueService::class);

        $umumLoket = Loket::query()->create([
            'nama' => 'Loket 1',
            'nomor' => 1,
            'jenis_loket' => Loket::JENIS_UMUM,
            'is_active' => true,
        ]);
        $umumPetugas = User::factory()->create(['loket_id' => $umumLoket->id, 'role' => 'petugas']);

        $bphtb = $queueService->createTicket(['jenis_layanan' => 'BPHTB']);

        $this->assertNull($queueService->next($umumPetugas));
        $this->assertDatabaseHas('antrians', [
            'id' => $bphtb->id,
            'nomor' => 'B001',
            'jenis_loket' => Loket::JENIS_BPHTB,
            'status' => Antrian::MENUNGGU,
            'loket_id' => null,
        ]);
    }

    public function test_bphtb_loket_cannot_call_umum_queue(): void
    {
        Carbon::setTestNow('2026-07-21 08:00:00');

        $queueService = app(QueueService::class);

        $bphtbLoket = Loket::query()->create([
            'nama' => 'Loket BPHTB',
            'nomor' => 6,
            'jenis_loket' => Loket::JENIS_BPHTB,
            'is_active' => true,
        ]);
        $bphtbPetugas = User::factory()->create(['loket_id' => $bphtbLoket->id, 'role' => 'petugas']);

        $umum = $queueService->createTicket(['jenis_layanan' => 'PBB']);

        $this->assertNull($queueService->next($bphtbPetugas));
        $this->assertDatabaseHas('antrians', [
            'id' => $umum->id,
            'nomor' => 'A001',
            'jenis_loket' => Loket::JENIS_UMUM,
            'status' => Antrian::MENUNGGU,
            'loket_id' => null,
        ]);
    }

    public function test_loket_current_returns_waiting_queue_for_logged_in_loket_type_only(): void
    {
        Carbon::setTestNow('2026-07-21 08:00:00');

        $queueService = app(QueueService::class);
        $umumLoket = Loket::query()->create([
            'nama' => 'Loket 1',
            'nomor' => 1,
            'jenis_loket' => Loket::JENIS_UMUM,
            'is_active' => true,
        ]);
        $petugas = User::factory()->create(['loket_id' => $umumLoket->id, 'role' => 'petugas']);

        for ($i = 0; $i < 11; $i++) {
            $queueService->createTicket(['jenis_layanan' => 'PBB']);
        }

        $queueService->createTicket(['jenis_layanan' => 'BPHTB']);

        $response = $this->actingAs($petugas)
            ->getJson(route('loket.current'));

        $response->assertOk()
            ->assertJsonPath('waiting_count', 11)
            ->assertJsonMissing(['waiting']);
    }

    public function test_loket_next_json_updates_waiting_queue_panel_data(): void
    {
        Carbon::setTestNow('2026-07-21 08:00:00');

        $queueService = app(QueueService::class);
        $loket = Loket::query()->create([
            'nama' => 'Loket BPHTB',
            'nomor' => 6,
            'jenis_loket' => Loket::JENIS_BPHTB,
            'is_active' => true,
        ]);
        $petugas = User::factory()->create(['loket_id' => $loket->id, 'role' => 'petugas']);

        $queueService->createTicket(['jenis_layanan' => 'PBB']);
        $queueService->createTicket(['jenis_layanan' => 'BPHTB']);
        $queueService->createTicket(['jenis_layanan' => 'BPHTB']);

        $response = $this->actingAs($petugas)
            ->postJson(route('loket.next'));

        $response->assertOk()
            ->assertJsonPath('nomor', 'B001')
            ->assertJsonPath('waiting_count', 1)
            ->assertJsonMissing(['waiting']);
    }

    public function test_tv_display_places_bphtb_and_umum_calls_on_matching_loket_cards(): void
    {
        Carbon::setTestNow('2026-07-21 08:00:00');

        $queueService = app(QueueService::class);

        $umumLoket = Loket::query()->create([
            'nama' => 'Loket 1',
            'nomor' => 1,
            'jenis_loket' => Loket::JENIS_UMUM,
            'is_active' => true,
        ]);
        $bphtbLoket = Loket::query()->create([
            'nama' => 'Loket BPHTB',
            'nomor' => 6,
            'jenis_loket' => Loket::JENIS_BPHTB,
            'is_active' => true,
        ]);
        $umumPetugas = User::factory()->create(['loket_id' => $umumLoket->id, 'role' => 'petugas']);
        $bphtbPetugas = User::factory()->create(['loket_id' => $bphtbLoket->id, 'role' => 'petugas']);

        $queueService->createTicket(['jenis_layanan' => 'Pajak Hotel']);
        $queueService->createTicket(['jenis_layanan' => 'BPHTB']);

        $queueService->next($umumPetugas);
        $queueService->next($bphtbPetugas);

        $lokets = app(TvDisplayService::class)->queueData()['lokets']->keyBy('nomor');

        $this->assertSame('A001', $lokets->get(1)['antrian']);
        $this->assertSame('B001', $lokets->get(6)['antrian']);
        $this->assertSame(Loket::JENIS_UMUM, $lokets->get(1)['jenis_loket']);
        $this->assertSame(Loket::JENIS_BPHTB, $lokets->get(6)['jenis_loket']);
        $this->assertNotNull($lokets->get(1)['dipanggil_at']);
        $this->assertNotNull($lokets->get(6)['dipanggil_at']);
    }

    public function test_tv_display_current_call_uses_most_recent_call_without_hiding_other_lokets(): void
    {
        $queueService = app(QueueService::class);

        $umumLoket = Loket::query()->create([
            'nama' => 'Loket 1',
            'nomor' => 1,
            'jenis_loket' => Loket::JENIS_UMUM,
            'is_active' => true,
        ]);
        $bphtbLoket = Loket::query()->create([
            'nama' => 'Loket BPHTB',
            'nomor' => 6,
            'jenis_loket' => Loket::JENIS_BPHTB,
            'is_active' => true,
        ]);
        $umumPetugas = User::factory()->create(['loket_id' => $umumLoket->id, 'role' => 'petugas']);
        $bphtbPetugas = User::factory()->create(['loket_id' => $bphtbLoket->id, 'role' => 'petugas']);

        Carbon::setTestNow('2026-07-21 08:00:00');
        $queueService->createTicket(['jenis_layanan' => 'Pajak Hotel']);
        $queueService->createTicket(['jenis_layanan' => 'BPHTB']);

        Carbon::setTestNow('2026-07-21 08:01:00');
        $queueService->next($bphtbPetugas);

        Carbon::setTestNow('2026-07-21 08:02:00');
        $queueService->next($umumPetugas);

        $data = app(TvDisplayService::class)->queueData();
        $lokets = $data['lokets']->keyBy('nomor');

        $this->assertSame('A001', $data['current_call']['nomor']);
        $this->assertSame(1, $data['current_call']['loket_nomor']);
        $this->assertSame('A001', $lokets->get(1)['antrian']);
        $this->assertSame('B001', $lokets->get(6)['antrian']);
    }
}
