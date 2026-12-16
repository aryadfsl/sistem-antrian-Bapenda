@extends('layouts.app')

@section('title', 'TV Display')

@section('content')
    <div class="settings-page-nav">
        <a class="settings-back-link" href="{{ route('admin.settings.edit') }}">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Pengaturan</span>
        </a>
        <nav class="settings-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a>
            <i class="bi bi-chevron-right"></i>
            <a href="{{ route('admin.settings.edit') }}">Pengaturan</a>
            <i class="bi bi-chevron-right"></i>
            <span>TV Display</span>
        </nav>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3 gap-3 flex-wrap">
        <h1 class="h3 fw-black mb-0">Pengaturan TV Display</h1>
        <a class="btn btn-outline-dark" href="{{ route('tv.index') }}" target="_blank" rel="noopener">
            <i class="bi bi-box-arrow-up-right me-1"></i>Buka TV
        </a>
    </div>

    @include('partials.flash')

    <section class="content-panel tv-admin-panel mb-4">
        <div>
            <h2 class="h5 fw-bold mb-3">Video Saat Ini</h2>
            <div class="tv-admin-preview">
                @if ($tv_video_url)
                    <video controls preload="metadata" data-video-player>
                        <source src="{{ $tv_video_url }}" type="video/mp4">
                    </video>
                    <div class="tv-admin-placeholder d-none" data-video-error>
                        <i class="bi bi-exclamation-triangle"></i>
                        <span>Video tidak dapat dimuat. Periksa akses file atau codec video.</span>
                    </div>
                @else
                    <div class="tv-admin-placeholder">
                        <i class="bi bi-camera-video-off"></i>
                        <span>Belum ada video yang diupload</span>
                    </div>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('admin.tv-display.update') }}" enctype="multipart/form-data" class="tv-admin-form">
            @csrf

            <div>
                <label class="form-label" for="video">Video Baru</label>
                <input id="video" name="video" type="file" accept="video/mp4" data-max-size="{{ $max_video_bytes }}" class="form-control @error('video') is-invalid @enderror">
                <div class="form-text">Format MP4, maksimal {{ $max_video_megabytes }} MB. Pilih video baru lalu tekan Simpan untuk langsung mengganti video lama.</div>
                @error('video')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label class="form-label" for="running_text">Running Text</label>
                <textarea id="running_text" name="running_text" rows="4" class="form-control @error('running_text') is-invalid @enderror" required>{{ old('running_text', $running_text) }}</textarea>
                @error('running_text')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex gap-2 flex-wrap">
                <button class="btn btn-dark" type="submit">
                    <i class="bi bi-check2 me-1"></i>Simpan
                </button>
            </div>
        </form>
    </section>

    <section class="content-panel">
        <h2 class="h5 fw-bold mb-3">Hapus Video</h2>
        <p class="text-muted">Video yang dihapus tidak akan tampil di TV Display. Running text tetap tersimpan.</p>
        <form method="POST" action="{{ route('admin.tv-display.destroy') }}" onsubmit="return confirm('Hapus video TV Display saat ini?')">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger" type="submit" @disabled(! $tv_video)>
                <i class="bi bi-trash me-1"></i>Hapus Video
            </button>
        </form>
    </section>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const videoInput = document.getElementById('video');

            if (! videoInput) {
                return;
            }

            videoInput.addEventListener('change', function () {
                const file = videoInput.files[0];
                const maxSize = Number(videoInput.dataset.maxSize);

                if (! file || ! maxSize || file.size <= maxSize) {
                    videoInput.setCustomValidity('');
                    return;
                }

                videoInput.value = '';
                videoInput.setCustomValidity('Ukuran video maksimal {{ $max_video_megabytes }} MB.');
                videoInput.reportValidity();
            });

            document.querySelectorAll('[data-video-player]').forEach(function (video) {
                video.addEventListener('error', function () {
                    const fallback = video.parentElement.querySelector('[data-video-error]');

                    video.classList.add('d-none');
                    fallback?.classList.remove('d-none');
                    console.error('Video TV Display gagal dimuat.', {
                        src: video.currentSrc || video.querySelector('source')?.src,
                        error: video.error,
                    });
                });
            });
        });
    </script>
@endpush
