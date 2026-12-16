<aside class="app-sidebar">
    <div class="sidebar-brand">
        <img src="{{ asset('images/logo/logo-bapenda.png') }}" alt="Logo BAPENDA Kota Bandung">
        <div>
            <div class="sidebar-title">BAPENDA</div>
            <div class="sidebar-subtitle">Sistem Antrian</div>
        </div>
    </div>

    <nav class="sidebar-nav" aria-label="Navigasi admin">
        <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>
        <a href="{{ route('admin.lokets.index') }}" class="sidebar-link {{ request()->routeIs('admin.lokets.*') ? 'active' : '' }}">
            <i class="bi bi-window"></i>
            <span>Loket</span>
        </a>
        <a href="{{ route('admin.riwayat.index') }}" class="sidebar-link {{ request()->routeIs('admin.riwayat.*') ? 'active' : '' }}">
            <i class="bi bi-clock-history"></i>
            <span>Riwayat</span>
        </a>
        <a href="{{ route('admin.settings.edit') }}" class="sidebar-link {{ request()->routeIs('admin.settings.*') || request()->routeIs('admin.qrcode.*') || request()->routeIs('admin.tv-display.*') || request()->routeIs('admin.queue-settings.*') ? 'active' : '' }}">
            <i class="bi bi-gear"></i>
            <span>Pengaturan</span>
        </a>
    </nav>

    <form method="POST" action="{{ route('logout') }}" class="sidebar-logout-form">
        @csrf
        <button class="sidebar-link sidebar-logout border-0 w-100" type="submit">
            <i class="bi bi-box-arrow-right"></i>
            <span>LOG OUT</span>
        </button>
    </form>
</aside>
