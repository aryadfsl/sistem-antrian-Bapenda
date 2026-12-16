@extends('layouts.app')

@section('title', 'Riwayat Antrian')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4 gap-3 flex-wrap">
        <h1 class="h3 fw-black mb-0">Riwayat Antrian</h1>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-success text-white" href="{{ route('admin.riwayat.excel', request()->query()) }}">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export Excel
            </a>
            <a class="btn btn-danger text-white" href="{{ route('admin.riwayat.pdf', request()->query()) }}">
                <i class="bi bi-file-earmark-pdf me-1"></i>Export PDF
            </a>
        </div>
    </div>

    <form class="content-panel mb-4 row g-3" method="GET">
        <div class="col-md-3">
            <label class="form-label" for="tanggal">Tanggal</label>
            <input id="tanggal" type="date" name="tanggal" value="{{ $filters['tanggal'] ?? '' }}" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="jenis_loket">Jenis Loket</label>
            <select id="jenis_loket" name="jenis_loket" class="form-select">
                <option value="semua" @selected(($filters['jenis_loket'] ?? 'semua') === 'semua')>Semua</option>
                @foreach ($jenisLoketOptions as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['jenis_loket'] ?? 'semua') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="loket_id">Loket</label>
            <select id="loket_id" name="loket_id" class="form-select">
                <option value="">Semua</option>
                @foreach ($lokets as $loket)
                    <option value="{{ $loket->id }}" @selected((string) ($filters['loket_id'] ?? '') === (string) $loket->id)>
                        {{ $loket->nama }} - {{ $loket->jenisLabel() }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="status">Status</label>
            <select id="status" name="status" class="form-select">
                @foreach (['semua' => 'Semua', 'MENUNGGU' => 'Menunggu', 'DIPANGGIL' => 'Dipanggil', 'SEDANG_DILAYANI' => 'Sedang Dilayani', 'SKIP' => 'Skip', 'SELESAI' => 'Selesai'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? 'semua') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1 d-flex align-items-end">
            <button class="btn btn-dark w-100" title="Filter riwayat">
                <i class="bi bi-search"></i>
            </button>
        </div>
    </form>

    <section class="content-panel table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Nomor</th>
                    <th>Jenis</th>
                    <th>Nama</th>
                    <th>Layanan</th>
                    <th>WhatsApp</th>
                    <th>Loket</th>
                    <th>Status</th>
                    <th>Mulai</th>
                    <th>Selesai</th>
                    <th>Durasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td>{{ $item->tanggal?->format('d/m/Y') }}</td>
                        <td>{{ $item->nomor }}</td>
                        <td>
                            <span class="badge text-bg-{{ $item->jenis_loket === 'bphtb' ? 'success' : 'primary' }}">
                                {{ $item->jenisLabel() }}
                            </span>
                        </td>
                        <td>{{ $item->nama_lengkap ?? '-' }}</td>
                        <td>{{ $item->jenis_layanan === 'Lainnya' ? ($item->jenis_layanan_lainnya ?? 'Lainnya') : ($item->jenis_layanan ?? '-') }}</td>
                        <td>{{ $item->nomor_whatsapp ?? '-' }}</td>
                        <td>{{ $item->loket?->nama ?? '-' }}</td>
                        <td>{{ $item->statusLabel() }}</td>
                        <td>{{ ($item->service_started_at ?: $item->mulai_at)?->format('H:i:s') ?? '-' }}</td>
                        <td>{{ ($item->service_finished_at ?: $item->selesai_at)?->format('H:i:s') ?? '-' }}</td>
                        <td>{{ ($item->service_duration ?? $item->durasi_detik) ? gmdate('H:i:s', $item->service_duration ?? $item->durasi_detik) : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center text-muted">Belum ada riwayat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        {{ $items->links() }}
    </section>
@endsection
