@extends('layouts.plain')

@section('title', 'Daftar Antrian')

@section('content')
    <main class="registration-page">
        <section class="registration-panel public-fade">
            <div class="registration-heading">
                <div class="public-logos">
                    <img src="{{ asset('images/logo/logo-bapenda.png') }}" alt="Logo BAPENDA Kota Bandung">
                    <img src="{{ asset('images/logo/logo-itenas.png') }}" alt="Logo ITENAS">
                </div>
                <h1>BAPENDA KOTA BANDUNG</h1>
                <h2>Sistem Antrian Pelayanan</h2>
                <p>Silakan isi data berikut untuk mendapatkan nomor antrian.</p>
            </div>

            <form method="POST" action="{{ route('antrian.store') }}" class="registration-form" id="registrationForm">
                @csrf

                <div>
                    <label class="form-label" for="nama_lengkap">Nama Lengkap</label>
                    <div class="input-group public-input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input
                            id="nama_lengkap"
                            name="nama_lengkap"
                            class="form-control @error('nama_lengkap') is-invalid @enderror"
                            value="{{ old('nama_lengkap') }}"
                            autocomplete="name"
                            placeholder="Masukkan nama lengkap"
                            required
                        >
                    </div>
                    @error('nama_lengkap')
                        <div class="d-block invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="jenis_layanan">Jenis Layanan</label>
                    <select
                        id="jenis_layanan"
                        name="jenis_layanan"
                        class="form-select @error('jenis_layanan') is-invalid @enderror"
                        required
                    >
                        <option value="">Pilih jenis layanan</option>
                        @foreach ($layananOptions as $option)
                            <option value="{{ $option }}" @selected(old('jenis_layanan') === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                    @error('jenis_layanan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div id="layananLainnyaWrap" class="{{ old('jenis_layanan') === 'Lainnya' ? '' : 'd-none' }}">
                    <label class="form-label" for="jenis_layanan_lainnya">Jenis Layanan Lainnya</label>
                    <input
                        id="jenis_layanan_lainnya"
                        name="jenis_layanan_lainnya"
                        class="form-control @error('jenis_layanan_lainnya') is-invalid @enderror"
                        value="{{ old('jenis_layanan_lainnya') }}"
                        placeholder="Tuliskan jenis layanan"
                    >
                    @error('jenis_layanan_lainnya')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="keperluan">Keperluan</label>
                    <textarea
                        id="keperluan"
                        name="keperluan"
                        rows="3"
                        class="form-control @error('keperluan') is-invalid @enderror"
                        placeholder="Contoh: Pembayaran PBB Tahun 2025"
                        required
                    >{{ old('keperluan') }}</textarea>
                    @error('keperluan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="nomor_whatsapp">Nomor WhatsApp</label>
                    @php
                        $nomorWhatsapp = preg_replace('/\D+/', '', (string) old('nomor_whatsapp'));
                        if (str_starts_with($nomorWhatsapp, '62')) {
                            $nomorWhatsapp = substr($nomorWhatsapp, 2);
                        } elseif (str_starts_with($nomorWhatsapp, '0')) {
                            $nomorWhatsapp = substr($nomorWhatsapp, 1);
                        }
                    @endphp
                    <div class="input-group public-input-group">
                        <span class="input-group-text whatsapp-icon"><i class="bi bi-whatsapp"></i></span>
                        <span class="input-group-text">+62</span>
                        <input
                            id="nomor_whatsapp"
                            name="nomor_whatsapp"
                            type="tel"
                            class="form-control @error('nomor_whatsapp') is-invalid @enderror"
                            value="{{ $nomorWhatsapp }}"
                            inputmode="tel"
                            placeholder="81234567890"
                            required
                        >
                    </div>
                    @error('nomor_whatsapp')
                        <div class="d-block invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <button class="btn btn-primary registration-submit" type="submit" id="registrationSubmit">
                    <span class="submit-ready"><i class="bi bi-ticket-perforated me-2"></i>DAFTAR ANTRIAN</span>
                    <span class="submit-loading d-none">
                        <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                        Memproses...
                    </span>
                </button>
            </form>

            <footer class="public-footer">Badan Pendapatan Daerah Kota Bandung</footer>
        </section>
    </main>
@endsection

@push('scripts')
    <script>
        const layananSelect = document.getElementById('jenis_layanan');
        const layananLainnyaWrap = document.getElementById('layananLainnyaWrap');
        const layananLainnyaInput = document.getElementById('jenis_layanan_lainnya');

        function toggleLayananLainnya() {
            const isOther = layananSelect.value === 'Lainnya';
            layananLainnyaWrap.classList.toggle('d-none', !isOther);
            layananLainnyaInput.required = isOther;
            if (!isOther) {
                layananLainnyaInput.value = '';
            }
        }

        layananSelect.addEventListener('change', toggleLayananLainnya);
        toggleLayananLainnya();

        document.getElementById('registrationForm').addEventListener('submit', function () {
            const button = document.getElementById('registrationSubmit');
            button.disabled = true;
            button.querySelector('.submit-ready').classList.add('d-none');
            button.querySelector('.submit-loading').classList.remove('d-none');
        });
    </script>
@endpush
