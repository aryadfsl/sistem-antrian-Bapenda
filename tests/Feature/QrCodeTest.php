<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_qr_code_uses_app_url_for_registration_url(): void
    {
        config(['app.url' => 'http://192.168.1.10/sistem-antrian-bapenda/public']);

        Setting::query()->updateOrCreate(
            ['key' => 'base_url_sistem'],
            ['value' => 'http://old-setting.example.test'],
        );

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.qrcode.index'));

        $response->assertOk();
        $response->assertSee('QR Code Pendaftaran Antrean');
        $response->assertSee('Kembali ke Pengaturan');
        $response->assertSee('Dashboard');
        $response->assertSee('Pengaturan');
        $response->assertSee('Download PNG');
        $response->assertSee('Tips Penggunaan');
        $response->assertDontSee('Mode');
        $response->assertDontSee('Sumber URL');
        $response->assertDontSee('Base URL');
        $response->assertDontSee('QR Code URL');
        $response->assertDontSee('http://192.168.1.10/sistem-antrian-bapenda/public', false);
        $response->assertDontSee('http://192.168.1.10/sistem-antrian-bapenda/public/antrian', false);
        $response->assertDontSee('http://old-setting.example.test', false);
        $response->assertDontSee('Download SVG');
        $response->assertDontSee('Test URL');
    }
}
