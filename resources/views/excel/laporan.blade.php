<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
</head>
<body>
    <table>
        <tr>
            <th colspan="11">Riwayat Antrian</th>
        </tr>
        <tr>
            <td colspan="11">
                Tanggal: {{ $filters['tanggal'] ? \Illuminate\Support\Carbon::parse($filters['tanggal'])->format('d/m/Y') : 'Semua' }} |
                Jenis Loket: {{ $filters['jenis_loket'] === 'semua' ? 'Semua' : ($jenisLoketOptions[$filters['jenis_loket']] ?? '-') }} |
                Status: {{ $filters['status'] === 'semua' ? 'Semua' : $filters['status'] }}
            </td>
        </tr>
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
        @forelse ($items as $item)
            <tr>
                <td>{{ \Illuminate\Support\Carbon::parse($item->tanggal)->format('d/m/Y') }}</td>
                <td>{{ $item->nomor }}</td>
                <td>{{ $jenisLoketOptions[$item->jenis_loket] ?? 'Umum' }}</td>
                <td>{{ $item->nama_lengkap ?? '-' }}</td>
                <td>{{ $item->jenis_layanan === 'Lainnya' ? ($item->jenis_layanan_lainnya ?? 'Lainnya') : ($item->jenis_layanan ?? '-') }}</td>
                <td>{{ $item->nomor_whatsapp ?? '-' }}</td>
                <td>{{ $item->loket?->nama ?? '-' }}</td>
                <td>{{ $item->statusLabel() }}</td>
                <td>{{ ($item->service_started_at ?: $item->mulai_at) ? \Illuminate\Support\Carbon::parse($item->service_started_at ?: $item->mulai_at)->format('H:i:s') : '-' }}</td>
                <td>{{ ($item->service_finished_at ?: $item->selesai_at) ? \Illuminate\Support\Carbon::parse($item->service_finished_at ?: $item->selesai_at)->format('H:i:s') : '-' }}</td>
                <td>{{ ($item->service_duration ?? $item->durasi_detik) ? gmdate('H:i:s', $item->service_duration ?? $item->durasi_detik) : '-' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="11">Belum ada data riwayat.</td>
            </tr>
        @endforelse
    </table>
</body>
</html>
