<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\TvDisplayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TvDisplayUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
    }

    public function test_admin_can_upload_tv_display_video_with_post_route(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $video = UploadedFile::fake()->create('display.mp4', 1024, 'video/mp4');

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tv-display.update'), [
                'video' => $video,
                'running_text' => 'Selamat datang di BAPENDA',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Pengaturan TV Display berhasil disimpan.');

        $path = Setting::value(TvDisplayService::VIDEO_KEY);

        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        $this->assertSame('Selamat datang di BAPENDA', Setting::value(TvDisplayService::RUNNING_TEXT_KEY));
    }

    public function test_tv_display_settings_page_has_settings_navigation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.tv-display.edit'));

        $response->assertOk();
        $response->assertSee('Kembali ke Pengaturan');
        $response->assertSee('Dashboard');
        $response->assertSee('Pengaturan');
        $response->assertSee('TV Display');
    }

    public function test_replacing_video_deletes_old_file_after_new_file_is_saved(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('videos/old.mp4', 'old video');
        Setting::query()->updateOrCreate(['key' => TvDisplayService::VIDEO_KEY], ['value' => 'videos/old.mp4']);

        app(TvDisplayService::class)->update(
            UploadedFile::fake()->create('new.mp4', 1024, 'video/mp4'),
            'Running text baru',
        );

        $path = Setting::value(TvDisplayService::VIDEO_KEY);

        $this->assertNotSame('videos/old.mp4', $path);
        Storage::disk('public')->assertExists($path);
        Storage::disk('public')->assertMissing('videos/old.mp4');
    }

    public function test_tv_display_video_url_uses_current_host_storage_path(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('videos/current.mp4', 'video');
        Setting::query()->updateOrCreate(['key' => TvDisplayService::VIDEO_KEY], ['value' => 'videos/current.mp4']);

        $settings = app(TvDisplayService::class)->settings();

        $this->assertSame('/storage/videos/current.mp4', $settings['tv_video_url']);
    }

    public function test_tv_display_running_text_is_rendered_repeatedly_for_led_marquee(): void
    {
        Setting::query()->updateOrCreate(
            ['key' => TvDisplayService::RUNNING_TEXT_KEY],
            ['value' => 'Pelayanan BAPENDA Kota Bandung'],
        );

        $response = $this->get(route('tv.index'));

        $response->assertOk();
        $this->assertSame(8, substr_count($response->getContent(), '<span data-running-text-item'));
        $this->assertStringContainsString(TvDisplayService::DEFAULT_RUNNING_TEXT, $response->getContent());
        $this->assertStringNotContainsString('Pelayanan BAPENDA Kota Bandung', $response->getContent());
    }

    public function test_tv_display_uses_welcome_running_text_by_default(): void
    {
        $response = $this->get(route('tv.index'));

        $response->assertOk();
        $response->assertSee(TvDisplayService::DEFAULT_RUNNING_TEXT);
    }
}
