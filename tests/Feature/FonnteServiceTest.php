<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Antrian;
use App\Models\Loket;
use App\Models\User;
use App\Services\FonnteService;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class FonnteServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
        $app['config']->set('queue.default', 'database');
    }

    public function test_send_text_uses_fonnte_configuration(): void
    {
        config()->set('services.fonnte', [
            'base_url' => 'https://api.fonnte.com',
            'send_endpoint' => '/send',
            'token' => 'fonnte-token',
            'connect_only' => true,
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true, 'detail' => 'success']),
        ]);

        $sent = app(FonnteService::class)->sendText('0812-3456 7890', 'Halo Budi');

        $this->assertTrue($sent);
        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request->hasHeader('Authorization', 'fonnte-token')
                && $request['target'] === '6281234567890'
                && $request['message'] === 'Halo Budi'
                && $request['connectOnly'] === true;
        });
    }

    public function test_send_text_uses_configured_fonnte_endpoint(): void
    {
        config()->set('services.fonnte', [
            'base_url' => 'https://api.fonnte.com',
            'send_endpoint' => 'custom-send',
            'token' => 'fonnte-token',
        ]);

        Http::fake([
            'https://api.fonnte.com/custom-send' => Http::response(['status' => true, 'detail' => 'success']),
        ]);

        $sent = app(FonnteService::class)->sendText('081234567890', 'Halo Budi');

        $this->assertTrue($sent);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.fonnte.com/custom-send');
    }

    public function test_registration_queues_whatsapp_and_returns_success_immediately(): void
    {
        $response = $this->post(route('antrian.store'), [
            'nama_lengkap' => 'Budi',
            'jenis_layanan' => 'PBB',
            'keperluan' => 'Pembayaran PBB',
            'nomor_whatsapp' => '81234567890',
        ]);

        $antrian = Antrian::query()->first();

        $this->assertNotNull($antrian);
        $this->assertSame('A001', $antrian->nomor);
        $this->assertSame('6281234567890', $antrian->nomor_whatsapp);
        $response
            ->assertRedirect(route('antrian.success', $antrian))
            ->assertSessionHas('whatsapp_queued', true);

        $jobs = DB::table('jobs')->orderBy('available_at')->get();

        $this->assertCount(2, $jobs);
        $this->assertStringContainsString(SendWhatsAppMessage::TYPE_QUEUE_CREATED, $jobs->first()->payload);
        $this->assertStringContainsString(SendWhatsAppMessage::TYPE_ALMOST_CALLED, $jobs->last()->payload);
    }

    public function test_queue_created_notifications_are_staggered_by_fifteen_seconds(): void
    {
        config()->set('services.fonnte.send_interval', 15);

        $items = collect(range(1, 3))->map(fn (int $number) => Antrian::query()->create([
            'nomor' => 'A'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
            'urutan' => $number,
            'tanggal' => today(),
            'jenis_loket' => Loket::JENIS_UMUM,
            'status' => Antrian::MENUNGGU,
            'nama_lengkap' => 'Budi',
            'jenis_layanan' => 'PBB',
            'keperluan' => 'Pembayaran PBB',
            'nomor_whatsapp' => '6281234567890',
        ]));

        $items->each(fn (Antrian $antrian) => $this->assertTrue(
            app(FonnteService::class)->queueCreatedNotification($antrian)
        ));

        $jobs = DB::table('jobs')->orderBy('id')->get();

        $this->assertCount(3, $jobs);
        $this->assertSame([15, 30, 45], $jobs->pluck('available_at')->map(
            fn (int $availableAt) => $availableAt - now()->timestamp
        )->all());
        $this->assertTrue($jobs->every(fn ($job) => $job->queue === 'whatsapp'));
        $this->assertStringContainsString(
            str_replace('\\', '\\\\', SendWhatsAppMessage::class),
            $jobs->first()->payload,
        );
    }

    public function test_queue_created_notification_is_queued_once_per_queue_number(): void
    {
        $antrian = Antrian::query()->create([
            'nomor' => 'A001',
            'urutan' => 1,
            'tanggal' => today(),
            'jenis_loket' => Loket::JENIS_UMUM,
            'status' => Antrian::MENUNGGU,
            'nama_lengkap' => 'Budi',
            'jenis_layanan' => 'PBB',
            'keperluan' => 'Pembayaran PBB',
            'nomor_whatsapp' => '6281234567890',
        ]);

        $this->assertTrue(app(FonnteService::class)->queueCreatedNotification($antrian));
        $this->assertTrue(app(FonnteService::class)->queueCreatedNotification($antrian));

        $this->assertDatabaseCount('jobs', 1);
    }

    public function test_whatsapp_job_sends_queue_created_message_with_official_template(): void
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
            'keperluan' => 'Pembayaran PBB',
            'nomor_whatsapp' => '081234567890',
        ]);

        (new SendWhatsAppMessage($antrian->id))->handle(app(FonnteService::class));

        Http::assertSent(function (Request $request) {
            $message = (string) $request['message'];

            return $request['target'] === '6281234567890'
                && $message === "Yth. Saudara/Saudari Budi,\n\n"
                    ."Terima kasih telah menggunakan layanan antrean BAPENDA Kota Bandung.\n\n"
                    ."Nomor antrean Anda:\n\n"
                    ."A001\n\n"
                    ."Silakan menunggu hingga nomor antrean Anda dipanggil.\n\n"
                    ."Mohon simpan pesan ini sebagai informasi nomor antrean Anda.\n\n"
                    ."Terima kasih.\n\n"
                    ."BAPENDA Kota Bandung";
        });
    }

    public function test_whatsapp_job_sends_almost_called_message_with_official_template(): void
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
            'nama_lengkap' => 'Cici',
            'jenis_layanan' => 'PBB',
            'nomor_whatsapp' => '081234567890',
        ]);

        (new SendWhatsAppMessage($antrian->id, SendWhatsAppMessage::TYPE_ALMOST_CALLED))->handle(app(FonnteService::class));

        Http::assertSent(function (Request $request) {
            $message = (string) $request['message'];

            return $request['target'] === '6281234567890'
                && $message === "Yth. Saudara/Saudari Cici,\n\n"
                    ."Nomor antrean Anda:\n\n"
                    ."A001\n\n"
                    ."sebentar lagi akan dipanggil.\n\n"
                    ."Mohon segera bersiap menuju loket pelayanan agar proses pelayanan dapat berjalan dengan lancar.\n\n"
                    ."Terima kasih.\n\n"
                    ."BAPENDA Kota Bandung";
        });
    }

    public function test_failed_fonnte_request_does_not_delete_queue_data(): void
    {
        config()->set('services.fonnte', [
            'base_url' => 'https://api.fonnte.com',
            'send_endpoint' => '/send',
            'token' => 'fonnte-token',
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => false], 500),
        ]);

        $antrian = app(QueueService::class)->createTicket([
            'nama_lengkap' => 'Budi',
            'jenis_layanan' => 'PBB',
            'keperluan' => 'Pembayaran PBB',
            'nomor_whatsapp' => '081234567890',
        ]);

        (new SendWhatsAppMessage($antrian->id))->handle(app(FonnteService::class));

        $this->assertDatabaseHas('antrians', [
            'id' => $antrian->id,
            'nomor' => 'A001',
            'nomor_whatsapp' => '6281234567890',
        ]);
    }

    public function test_fonnte_http_500_rejection_logs_full_response_context(): void
    {
        config()->set('services.fonnte', [
            'base_url' => 'https://api.fonnte.com',
            'send_endpoint' => '/send',
            'token' => 'fonnte-token',
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'status' => false,
                'detail' => 'token invalid',
            ], 500),
        ]);
        Log::shouldReceive('info')->withAnyArgs()->byDefault();
        Log::shouldReceive('error')->withAnyArgs()->byDefault();
        Log::shouldReceive('error')
            ->with('Fonnte rejected message.', \Mockery::on(function (array $context) {
                return $context['http_status'] === 500
                    && $context['status'] === false
                    && $context['detail'] === 'token invalid'
                    && str_contains($context['response_body'], 'token invalid')
                    && $context['reason'] === 'HTTP request was not successful.';
            }))
            ->once();

        $sent = app(FonnteService::class)->sendText('081234567890', 'Halo Budi');

        $this->assertFalse($sent);
    }

    public function test_fonnte_http_200_with_status_false_is_not_treated_as_sent(): void
    {
        config()->set('services.fonnte', [
            'base_url' => 'https://api.fonnte.com',
            'send_endpoint' => '/send',
            'token' => 'fonnte-token',
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'status' => false,
                'detail' => 'Saldo tidak cukup',
            ], 200),
        ]);

        $sent = app(FonnteService::class)->sendText('081234567890', 'Halo Budi');

        $this->assertFalse($sent);
    }

    public function test_fonnte_http_200_without_status_is_not_treated_as_sent(): void
    {
        config()->set('services.fonnte', [
            'base_url' => 'https://api.fonnte.com',
            'send_endpoint' => '/send',
            'token' => 'fonnte-token',
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'detail' => 'Request diterima tetapi belum jelas terkirim',
            ], 200),
        ]);

        $sent = app(FonnteService::class)->sendText('081234567890', 'Halo Budi');

        $this->assertFalse($sent);
    }

    public function test_fonnte_http_200_with_failure_message_is_not_treated_as_sent(): void
    {
        config()->set('services.fonnte', [
            'base_url' => 'https://api.fonnte.com',
            'send_endpoint' => '/send',
            'token' => 'fonnte-token',
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'status' => true,
                'detail' => 'Pesan gagal dikirim',
            ], 200),
        ]);

        $sent = app(FonnteService::class)->sendText('081234567890', 'Halo Budi');

        $this->assertFalse($sent);
    }

    public function test_whatsapp_job_does_not_log_finished_when_fonnte_rejects_message(): void
    {
        config()->set('services.fonnte', [
            'base_url' => 'https://api.fonnte.com',
            'send_endpoint' => '/send',
            'token' => 'fonnte-token',
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'status' => false,
                'detail' => 'Saldo tidak cukup',
            ], 200),
        ]);
        Log::shouldReceive('info')->withAnyArgs()->byDefault();
        Log::shouldReceive('error')->withAnyArgs()->byDefault();
        Log::shouldReceive('error')
            ->with('Fonnte rejected message.', \Mockery::type('array'))
            ->once();
        Log::shouldReceive('info')
            ->with('Fonnte WhatsApp job finished.', \Mockery::type('array'))
            ->never();

        $antrian = app(QueueService::class)->createTicket([
            'nama_lengkap' => 'Budi',
            'jenis_layanan' => 'PBB',
            'keperluan' => 'Pembayaran PBB',
            'nomor_whatsapp' => '081234567890',
        ]);

        (new SendWhatsAppMessage($antrian->id))->handle(app(FonnteService::class));
    }

    public function test_next_does_not_send_whatsapp_notification(): void
    {
        config()->set('services.fonnte', [
            'base_url' => 'https://api.fonnte.com',
            'send_endpoint' => '/send',
            'token' => 'fonnte-token',
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true, 'detail' => 'success']),
        ]);

        $loket = Loket::query()->create([
            'nama' => 'Loket 1',
            'nomor' => 1,
            'jenis_loket' => Loket::JENIS_UMUM,
            'is_active' => true,
        ]);
        $petugas = User::factory()->create(['loket_id' => $loket->id, 'role' => 'petugas']);

        app(QueueService::class)->createTicket([
            'nama_lengkap' => 'Budi',
            'jenis_layanan' => 'PBB',
            'keperluan' => 'Pembayaran PBB',
            'nomor_whatsapp' => '081234567890',
        ]);

        app(QueueService::class)->next($petugas);

        Http::assertNothingSent();
    }

    public function test_registration_rejects_invalid_whatsapp_number(): void
    {
        $response = $this
            ->from(route('antrian.create'))
            ->post(route('antrian.store'), [
                'nama_lengkap' => 'Budi',
                'jenis_layanan' => 'PBB',
                'keperluan' => 'Pembayaran PBB',
                'nomor_whatsapp' => '81234',
            ]);

        $response
            ->assertRedirect(route('antrian.create'))
            ->assertSessionHasErrors([
                'nomor_whatsapp' => 'Masukkan nomor WhatsApp yang valid.',
            ]);

        $this->assertDatabaseCount('antrians', 0);
    }
}
