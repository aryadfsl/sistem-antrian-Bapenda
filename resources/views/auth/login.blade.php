@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <section class="auth-page">
        <div class="auth-visual">
            <div class="auth-copy">
                <div class="auth-logos">
                    <img src="{{ asset('images/logo/logo-bapenda.png') }}" alt="Logo BAPENDA Kota Bandung">
                    <img src="{{ asset('images/logo/logo-itenas.png') }}" alt="Logo ITENAS">
                </div>
                <p class="auth-eyebrow">SISTEM ANTRIAN PELAYANAN</p>
                <h1>BADAN PENDAPATAN DAERAH<br>KOTA BANDUNG</h1>
                <p>Panel terpadu untuk pelayanan antrean loket yang cepat, tertib, dan mudah dipantau.</p>
            </div>
        </div>

        <div class="auth-form-side">
            <div class="login-panel">
                <div class="panel-kicker">PANEL ADMIN</div>
                <h2>Masuk ke akun anda</h2>
                <p class="form-hint">Kelola loket dan antrian layanan hari ini</p>

                <form method="POST" action="{{ route('login.store') }}" id="loginForm" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label class="form-label" for="username">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            class="form-control @error('username') is-invalid @enderror"
                            value="{{ $errors->any() ? old('username') : '' }}"
                            autocomplete="username"
                            autofocus
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="password">Kata Sandi</label>
                        <div class="input-group">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                autocomplete="current-password"
                            >
                            <button
                                type="button"
                                class="btn btn-outline-secondary"
                                id="togglePassword"
                                aria-label="Tampilkan password"
                                aria-controls="password"
                            >
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between gap-3 mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                            <label class="form-check-label small" for="remember">Ingatkan saya</label>
                        </div>
                    </div>

                    <button class="btn btn-primary w-100 py-2" type="submit" id="loginButton">
                        <span class="spinner-border spinner-border-sm me-2 d-none" id="loginSpinner" aria-hidden="true"></span>
                        <span id="loginButtonText">MASUK</span>
                    </button>
                </form>

                <div class="form-note">Hanya untuk petugas & admin loket yang terdaftar</div>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const loginForm = document.getElementById('loginForm');
            const loginButton = document.getElementById('loginButton');
            const loginSpinner = document.getElementById('loginSpinner');
            const loginButtonText = document.getElementById('loginButtonText');
            const passwordInput = document.getElementById('password');
            const togglePassword = document.getElementById('togglePassword');
            const togglePasswordIcon = togglePassword.querySelector('i');

            togglePassword.addEventListener('click', function () {
                const isPassword = passwordInput.type === 'password';

                passwordInput.type = isPassword ? 'text' : 'password';
                togglePassword.setAttribute('aria-label', isPassword ? 'Sembunyikan password' : 'Tampilkan password');
                togglePasswordIcon.classList.toggle('bi-eye', ! isPassword);
                togglePasswordIcon.classList.toggle('bi-eye-slash', isPassword);
                passwordInput.focus();
            });

            loginForm.addEventListener('submit', function () {
                loginButton.disabled = true;
                loginSpinner.classList.remove('d-none');
                loginButtonText.textContent = 'Masuk...';
            });

            window.addEventListener('pageshow', function () {
                loginButton.disabled = false;
                loginSpinner.classList.add('d-none');
                loginButtonText.textContent = 'MASUK';
            });

            @if ($errors->any())
                Swal.fire({
                    icon: 'error',
                    title: 'Username atau Password Salah',
                    text: 'Silakan periksa kembali akun Anda.',
                    confirmButtonColor: '#0B4EA2'
                });
            @endif

            @if (session('status'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil Logout',
                    text: 'Anda telah keluar dari sistem.',
                    confirmButtonColor: '#0B4EA2'
                });
            @endif
        });
    </script>
@endsection
