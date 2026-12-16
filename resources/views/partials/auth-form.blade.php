<section class="auth-page">
    <div class="auth-visual">
        <div class="auth-copy">
            <h1>Kelola loket & nomor antrian dalam satu papan kendali.</h1>
            <p>Admin memanggil, menunda, dan menyelesaikan antrian secara real-time. Pengunjung cukup melihat layar.</p>
        </div>
    </div>

    <div class="auth-form-side">
        <div class="login-panel">
            <div class="panel-kicker">PANEL ADMIN</div>
            <h2>Masuk ke akun anda</h2>
            <p class="form-hint">Kelola loket dan antrian layanan hari ini</p>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control @error('username') is-invalid @enderror" value="{{ old('username', 'admin') }}" autofocus>
                    @error('username')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="password">Kata Sandi</label>
                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" value="admin123">
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex align-items-center justify-content-between gap-3 mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                        <label class="form-check-label small" for="remember">Ingatkan saya</label>
                    </div>
                </div>

                <button class="btn btn-dark w-100 py-2">MASUK</button>
            </form>

            <div class="form-note">Hanya untuk petugas & admin loket yang terdaftar</div>
        </div>
    </div>
</section>
