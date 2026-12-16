@extends('layouts.plain')

@section('title', 'Pendaftaran Berhasil')

@section('content')
    @php
        $jenisLayanan = $antrian->jenis_layanan === 'Lainnya' && ! empty($antrian->jenis_layanan_lainnya)
            ? $antrian->jenis_layanan_lainnya
            : $antrian->jenis_layanan;
        $tanggalAntrean = $antrian->tanggal?->format('d/m/Y') ?? now()->format('d/m/Y');
        $jamAntrean = $antrian->created_at?->format('H:i') ?? now()->format('H:i');
        $ticketData = [
            'nomor' => (string) $antrian->nomor,
            'jenis_layanan' => (string) $jenisLayanan,
            'tanggal' => (string) $tanggalAntrean,
            'jam' => (string) $jamAntrean,
        ];
    @endphp

    <main class="registration-page">
        <section class="success-panel public-fade" aria-label="Pendaftaran berhasil">
            <div class="public-logos">
                <img src="{{ asset('images/logo/logo-bapenda.png') }}" alt="Logo BAPENDA Kota Bandung">
                <img src="{{ asset('images/logo/logo-itenas.png') }}" alt="Logo ITENAS">
            </div>
            <div class="success-icon">
                <i class="bi bi-check2"></i>
            </div>
            <h1><span aria-hidden="true">✅</span> Pendaftaran Berhasil</h1>
            <p class="success-label">Nomor Antrian Anda</p>
            <div class="success-number">{{ $antrian->nomor }}</div>
            <p class="success-label">Status</p>
            <div class="success-status badge text-bg-success">{{ $antrian->status }}</div>
            <button
                class="btn btn-outline-primary success-download"
                type="button"
                id="downloadQueueNumber"
            >
                <span aria-hidden="true">📥</span> Download Nomor Antrean
            </button>
            <p class="success-message">
                @if (session('whatsapp_queued', true))
                    Nomor antrean Anda telah berhasil dibuat dan akan dikirim ke WhatsApp.
                    Silakan menunggu hingga nomor Anda dipanggil.
                @else
                    Nomor antrean berhasil dibuat, namun WhatsApp belum berhasil dikirim. Silakan hubungi petugas.
                @endif
            </p>
            <div class="redirect-note">
                Kembali ke halaman daftar dalam <strong id="countdown">10</strong> detik.
            </div>
            <a href="{{ route('antrian.create') }}" class="btn btn-primary success-link">
                <i class="bi bi-arrow-repeat me-2"></i>DAFTAR LAGI
            </a>
        </section>
    </main>
@endsection

@push('scripts')
    <script>
        const ticketData = {{ Illuminate\Support\Js::from($ticketData) }};

        function drawCenteredText(context, text, x, y, maxWidth, lineHeight) {
            const words = String(text).split(' ');
            const lines = [];
            let line = '';

            words.forEach((word) => {
                const testLine = line ? `${line} ${word}` : word;

                if (context.measureText(testLine).width > maxWidth && line) {
                    lines.push(line);
                    line = word;
                } else {
                    line = testLine;
                }
            });

            lines.push(line);
            lines.forEach((item, index) => context.fillText(item, x, y + (index * lineHeight)));

            return y + ((lines.length - 1) * lineHeight);
        }

        function downloadQueueNumberImage() {
            const canvas = document.createElement('canvas');
            canvas.width = 1080;
            canvas.height = 1350;

            const context = canvas.getContext('2d');
            context.fillStyle = '#f7fafc';
            context.fillRect(0, 0, canvas.width, canvas.height);

            context.fillStyle = '#0f4c81';
            context.fillRect(0, 0, canvas.width, 190);

            context.textAlign = 'center';
            context.textBaseline = 'middle';
            context.fillStyle = '#ffffff';
            context.font = '700 52px "Segoe UI Emoji", Arial, sans-serif';
            context.fillText('🏛️ BAPENDA Kota Bandung', canvas.width / 2, 95);

            context.fillStyle = '#ffffff';
            context.strokeStyle = '#d8e5f0';
            context.lineWidth = 3;
            context.beginPath();
            context.roundRect(90, 260, 900, 880, 28);
            context.fill();
            context.stroke();

            context.fillStyle = '#334155';
            context.font = '800 46px Arial, sans-serif';
            context.fillText('NOMOR ANTREAN', canvas.width / 2, 350);

            context.fillStyle = '#0f4c81';
            context.font = '900 172px Arial, sans-serif';
            context.fillText(ticketData.nomor, canvas.width / 2, 515);

            context.fillStyle = '#64748b';
            context.font = '700 34px Arial, sans-serif';
            context.fillText('Jenis Layanan', canvas.width / 2, 665);

            context.fillStyle = '#111827';
            context.font = '800 46px Arial, sans-serif';
            let nextY = drawCenteredText(context, ticketData.jenis_layanan, canvas.width / 2, 728, 760, 56);

            context.fillStyle = '#64748b';
            context.font = '700 34px Arial, sans-serif';
            context.fillText('Tanggal', canvas.width / 2, nextY + 120);

            context.fillStyle = '#111827';
            context.font = '800 44px Arial, sans-serif';
            context.fillText(ticketData.tanggal, canvas.width / 2, nextY + 178);

            context.fillStyle = '#64748b';
            context.font = '700 34px Arial, sans-serif';
            context.fillText('Jam', canvas.width / 2, nextY + 280);

            context.fillStyle = '#111827';
            context.font = '800 44px Arial, sans-serif';
            context.fillText(ticketData.jam, canvas.width / 2, nextY + 338);

            context.fillStyle = '#475569';
            context.font = '600 36px Arial, sans-serif';
            drawCenteredText(
                context,
                'Silakan menunggu hingga nomor antrean Anda dipanggil.',
                canvas.width / 2,
                1220,
                840,
                48,
            );

            canvas.toBlob((blob) => {
                const link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = `Nomor-Antrean-${ticketData.nomor}.png`;
                link.click();
                URL.revokeObjectURL(link.href);
            }, 'image/png');
        }

        document.getElementById('downloadQueueNumber').addEventListener('click', downloadQueueNumberImage);

        let remainingSeconds = 10;
        const countdown = document.getElementById('countdown');

        const redirectTimer = setInterval(() => {
            remainingSeconds -= 1;
            countdown.textContent = remainingSeconds;

            if (remainingSeconds <= 0) {
                clearInterval(redirectTimer);
                window.location.href = "{{ route('antrian.create') }}";
            }
        }, 1000);
    </script>
@endpush
