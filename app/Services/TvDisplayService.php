<?php

namespace App\Services;

use App\Models\Antrian;
use App\Models\Loket;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class TvDisplayService
{
    public const VIDEO_KEY = 'tv_video';
    public const RUNNING_TEXT_KEY = 'running_text';
    public const DEFAULT_RUNNING_TEXT = 'Selamat datang di Sistem Antrean BAPENDA Kota Bandung.';
    public const MAX_VIDEO_KILOBYTES = 204800;
    public const MAX_VIDEO_MEGABYTES = 200;

    public function settings(): array
    {
        $video = Setting::value(self::VIDEO_KEY);

        return [
            'tv_video' => $video,
            'tv_video_url' => $this->videoUrl($video),
            'max_video_megabytes' => self::MAX_VIDEO_MEGABYTES,
            'max_video_bytes' => self::MAX_VIDEO_KILOBYTES * 1024,
            'running_text' => Setting::value(self::RUNNING_TEXT_KEY, self::DEFAULT_RUNNING_TEXT),
        ];
    }

    public function update(?UploadedFile $video, string $runningText): void
    {
        if ($video) {
            $this->replaceVideo($video);
        }

        Setting::query()->updateOrCreate(
            ['key' => self::RUNNING_TEXT_KEY],
            ['value' => $runningText],
        );
    }

    public function deleteVideo(): void
    {
        $currentVideo = Setting::value(self::VIDEO_KEY);

        if ($currentVideo && Storage::disk('public')->exists($currentVideo)) {
            Storage::disk('public')->delete($currentVideo);
        }

        Setting::query()->updateOrCreate(['key' => self::VIDEO_KEY], ['value' => null]);
    }

    public function queueData(): array
    {
        $activeCalls = Antrian::query()
            ->with('loket')
            ->hariIni()
            ->whereIn('status', [Antrian::DIPANGGIL, Antrian::SEDANG_DILAYANI, Antrian::SKIP, Antrian::SELESAI])
            ->latest('dipanggil_at')
            ->latest('updated_at')
            ->get();

        $activeByLoket = $activeCalls->unique('loket_id')->keyBy('loket_id');
        $currentCall = $activeCalls->firstWhere('status', Antrian::DIPANGGIL) ?: $activeCalls->first();

        return [
            'current_call' => $currentCall ? $this->displayPayload($currentCall) : null,
            'lokets' => Loket::query()
                ->where('is_active', true)
                ->orderBy('nomor')
                ->get()
                ->map(function (Loket $loket) use ($activeByLoket) {
                    $active = $activeByLoket->get($loket->id);

                    return [
                        'nomor' => $loket->nomor,
                        'nama' => $loket->nama,
                        'jenis_loket' => $loket->jenis_loket,
                        'jenis_label' => $loket->jenisLabel(),
                        'antrian' => $active?->nomor,
                        'status' => $active?->status,
                        'status_label' => $active?->statusLabel(),
                        'dipanggil_at' => $active?->dipanggil_at?->toIso8601String(),
                    ];
                })
                ->values(),
        ];
    }

    private function displayPayload(Antrian $antrian): array
    {
        return [
            'nomor' => $antrian->nomor,
            'loket_nomor' => $antrian->loket?->nomor,
            'loket_nama' => $antrian->loket?->nama,
            'jenis_loket' => $antrian->jenis_loket,
            'jenis_label' => $antrian->jenisLabel(),
            'status' => $antrian->status,
            'status_label' => $antrian->statusLabel(),
            'dipanggil_at' => $antrian->dipanggil_at?->toIso8601String(),
        ];
    }

    private function replaceVideo(UploadedFile $video): void
    {
        $currentVideo = Setting::value(self::VIDEO_KEY);

        $path = $video->store('videos', 'public');

        if (! $path) {
            throw new \RuntimeException('Video gagal disimpan.');
        }

        Setting::query()->updateOrCreate(['key' => self::VIDEO_KEY], ['value' => $path]);

        if ($currentVideo && Storage::disk('public')->exists($currentVideo)) {
            Storage::disk('public')->delete($currentVideo);
        }
    }

    private function videoUrl(?string $path): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }
}
