@extends('layouts.app')

@section('title', 'QR Code')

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
            <span>QR Code</span>
        </nav>
    </div>

    <section class="qr-code-panel">
        <div class="qr-preview-card">
            <div class="qr-heading">
                <span class="qr-heading-icon">
                    <i class="bi bi-qr-code"></i>
                </span>
                <h1>QR Code Pendaftaran Antrean</h1>
                <p>Silakan unduh dan cetak QR Code ini. Masyarakat dapat melakukan scan QR Code untuk mengambil nomor antrean secara mandiri.</p>
            </div>

            <div class="qr-preview">
                <img src="{{ $qrDataUri }}" alt="QR Code Pendaftaran">
            </div>

            <div class="qr-actions">
                <a class="btn btn-dark" href="{{ route('admin.qrcode.png') }}">
                    <i class="bi bi-filetype-png me-1"></i>Download PNG
                </a>
            </div>

            <div class="qr-tips">
                <div class="qr-tips-title">
                    <i class="bi bi-info-circle"></i>
                    <span>Tips Penggunaan</span>
                </div>
                <ol>
                    <li>Download QR Code.</li>
                    <li>Cetak pada ukuran yang sesuai.</li>
                    <li>Tempelkan di area pelayanan.</li>
                    <li>Masyarakat cukup melakukan scan untuk mengambil nomor antrean.</li>
                </ol>
            </div>
        </div>
    </section>
@endsection
