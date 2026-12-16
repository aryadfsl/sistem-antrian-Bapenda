<header class="admin-navbar">
    <div class="admin-user">
        <div class="admin-avatar"><i class="bi bi-person-fill"></i></div>
        <div>
            <div class="fw-bold">{{ auth()->user()->name ?? '' }}</div>
            <div class="small text-uppercase">{{ auth()->user()->role ?? '' }}</div>
        </div>
    </div>
    <div class="navbar-logos">
        <span>Dikembangkan bersama</span>
        <img src="{{ asset('images/logo/logo-bapenda.png') }}" alt="Logo BAPENDA">
        <img src="{{ asset('images/logo/logo-itenas.png') }}" alt="Logo ITENAS">
    </div>
</header>
