@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <nav class="settings-breadcrumb mb-3" aria-label="Breadcrumb">
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
        <i class="bi bi-chevron-right"></i>
        <span>Pengaturan</span>
    </nav>

    <div class="page-header">
        <div>
            <h1 class="h3 fw-black mb-1">Pengaturan</h1>
            <p class="text-muted mb-0">Kelola konfigurasi sistem antrean dari satu tempat.</p>
        </div>
    </div>

    @include('partials.flash')

    <section class="settings-hub-grid mb-4">
        <a class="settings-hub-card" href="{{ route('admin.qrcode.index') }}">
            <span class="settings-hub-icon">
                <i class="bi bi-qr-code"></i>
            </span>
            <strong>QR Code</strong>
            <small>Unduh QR Code pendaftaran antrean mandiri.</small>
        </a>

        <a class="settings-hub-card" href="{{ route('admin.tv-display.edit') }}">
            <span class="settings-hub-icon">
                <i class="bi bi-tv"></i>
            </span>
            <strong>TV Display</strong>
            <small>Atur video informasi dan running text TV Display.</small>
        </a>

        <a class="settings-hub-card" href="#reset-antrean">
            <span class="settings-hub-icon">
                <i class="bi bi-arrow-clockwise"></i>
            </span>
            <strong>Reset Antrean</strong>
            <small>Atur reset otomatis atau reset manual nomor antrean.</small>
        </a>
    </section>

    <section class="content-panel dashboard-queue-settings" id="reset-antrean">
        <div class="settings-page-nav settings-page-nav-compact">
            <nav class="settings-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('admin.dashboard') }}">Dashboard</a>
                <i class="bi bi-chevron-right"></i>
                <a href="{{ route('admin.settings.edit') }}">Pengaturan</a>
                <i class="bi bi-chevron-right"></i>
                <span>Reset Antrean</span>
            </nav>
        </div>

        <div class="dashboard-section-heading">
            <div>
                <h2 class="h5 fw-bold mb-1">Reset Antrean</h2>
                <p class="text-muted mb-0">Atur kapan nomor antrean dimulai ulang.</p>
            </div>
            @if ($queueResetLastDate)
                <span class="dashboard-reset-note">
                    <i class="bi bi-clock-history"></i>
                    Reset terakhir: {{ $queueResetLastDate }}
                </span>
            @endif
        </div>

        <form method="POST" action="{{ route('admin.queue-settings.update') }}" class="row g-3">
            @csrf
            @method('PUT')

            <div class="col-12">
                <label class="form-label">Mode Reset Nomor Antrean</label>
                <div class="reset-mode-options">
                    <label class="reset-mode-option">
                        <input type="radio" name="queue_reset_mode" value="manual" @checked(old('queue_reset_mode', $queueResetMode) === 'manual')>
                        <span>
                            <strong>Manual</strong>
                            <small>Nomor antrean direset hanya saat Admin menekan tombol reset.</small>
                        </span>
                    </label>
                    <label class="reset-mode-option">
                        <input type="radio" name="queue_reset_mode" value="automatic" @checked(old('queue_reset_mode', $queueResetMode) === 'automatic')>
                        <span>
                            <strong>Otomatis</strong>
                            <small>Sistem mereset antrean aktif otomatis setiap hari pukul 23:59 WIB.</small>
                        </span>
                    </label>
                </div>
                @error('queue_reset_mode')
                    <div class="text-danger small mt-2">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label" for="queue_reset_time">Jam Reset Otomatis</label>
                <input
                    id="queue_reset_time"
                    name="queue_reset_time"
                    type="time"
                    class="form-control @error('queue_reset_time') is-invalid @enderror"
                    value="{{ old('queue_reset_time', $queueResetTime) }}"
                >
                @error('queue_reset_time')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Jadwal deploy: 23:59 WIB (Asia/Jakarta).</div>
            </div>

            <div class="col-md-8 d-flex align-items-end">
                <button class="btn btn-dark" type="submit">
                    <i class="bi bi-check2 me-1"></i>Simpan Pengaturan
                </button>
            </div>
        </form>

        <div class="dashboard-manual-reset">
            <div>
                <h3 class="h6 fw-bold mb-1">Reset Nomor Antrean Manual</h3>
                <p class="text-muted mb-0">Antrean aktif dipindahkan ke riwayat, lalu nomor berikutnya dimulai lagi dari A001 dan B001.</p>
            </div>
            <form method="POST" action="{{ route('admin.queue-settings.reset') }}" onsubmit="return confirm('Reset nomor antrean aktif hari ini? Data antrean aktif akan dipindahkan ke riwayat.');">
                @csrf
                <button class="btn btn-danger" type="submit">
                    <i class="bi bi-arrow-clockwise me-1"></i>Reset Nomor Antrean
                </button>
            </form>
        </div>
    </section>
@endsection
