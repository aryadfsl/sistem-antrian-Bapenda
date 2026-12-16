@extends('layouts.app')

@section('title', 'Pengaturan Antrean')

@section('content')
    <h1 class="h3 fw-black mb-3">Pengaturan Antrean</h1>
    @include('partials.flash')

    <section class="content-panel mb-4">
        <form method="POST" action="{{ route('admin.queue-settings.update') }}" class="row g-3">
            @csrf
            @method('PUT')

            <div class="col-12">
                <label class="form-label">Mode Reset Nomor Antrean</label>
                <div class="reset-mode-options">
                    <label class="reset-mode-option">
                        <input type="radio" name="queue_reset_mode" value="manual" @checked(old('queue_reset_mode', $mode) === 'manual')>
                        <span>
                            <strong>Manual</strong>
                            <small>Nomor antrean direset hanya saat Admin menekan tombol reset.</small>
                        </span>
                    </label>
                    <label class="reset-mode-option">
                        <input type="radio" name="queue_reset_mode" value="automatic" @checked(old('queue_reset_mode', $mode) === 'automatic')>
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
                    value="{{ old('queue_reset_time', $time) }}"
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
    </section>

    <section class="content-panel">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
            <div>
                <h2 class="h5 fw-bold mb-2">Reset Nomor Antrean Manual</h2>
                <p class="text-muted mb-0">Seluruh antrean aktif akan dipindahkan ke riwayat, lalu nomor berikutnya dimulai lagi dari A001 dan B001.</p>
                @if ($lastResetDate)
                    <p class="text-muted small mt-2 mb-0">Reset otomatis/manual terakhir tercatat pada {{ $lastResetDate }}.</p>
                @endif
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
