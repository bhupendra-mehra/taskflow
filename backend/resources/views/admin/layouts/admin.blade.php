<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin Portal') — {{ config('app.name', 'TaskFlow') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="admin-shell">
    <aside class="sidebar" id="adminSidebar" aria-label="Admin navigation">
        <a href="{{ route('admin.dashboard') }}" class="sidebar-brand">
            <span class="brand-mark">TF</span>
            <div>
                <strong>{{ config('app.name', 'TaskFlow') }}</strong>
                <span>Admin Portal</span>
            </div>
        </a>

        <nav class="sidebar-nav">
            <div class="nav-section">Overview</div>
            <a href="{{ route('admin.dashboard') }}"
               class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                Dashboard
            </a>

            <div class="nav-section">Management</div>
            <a href="{{ route('admin.users.index') }}"
               class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                Users
            </a>
            <a href="{{ route('admin.tasks.index') }}"
               class="nav-link {{ request()->routeIs('admin.tasks.*') ? 'active' : '' }}">
                Tasks
            </a>

            <div class="nav-section">Security</div>
            <a href="{{ route('admin.tokens.index') }}"
               class="nav-link {{ request()->routeIs('admin.tokens.*') ? 'active' : '' }}">
                API Tokens
            </a>
            <a href="{{ route('admin.audit-logs.index') }}"
               class="nav-link {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}">
                Audit Logs
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user">{{ auth()->user()->name }}</div>
            <div>{{ auth()->user()->email }}</div>
        </div>
    </aside>

    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="admin-main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="btn menu-toggle" id="menuToggle" aria-label="Toggle menu">
                    Menu
                </button>
                <h1 class="topbar-title">@yield('title', 'Dashboard')</h1>
            </div>

            <div class="topbar-actions">
                <form method="POST" action="{{ route('admin.logout') }}" class="inline-form">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">Sign out</button>
                </form>
            </div>
        </header>

        <main class="content">
            @if (session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif

            @if (session('error'))
                <div class="alert alert-error" role="alert">{{ session('error') }}</div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
    (function () {
        var toggle = document.getElementById('menuToggle');
        var sidebar = document.getElementById('adminSidebar');
        var backdrop = document.getElementById('sidebarBackdrop');

        function closeMenu() {
            sidebar.classList.remove('open');
            backdrop.classList.remove('open');
        }

        if (toggle && sidebar && backdrop) {
            toggle.addEventListener('click', function () {
                sidebar.classList.toggle('open');
                backdrop.classList.toggle('open');
            });
            backdrop.addEventListener('click', closeMenu);
        }

        document.addEventListener('submit', function (event) {
            var message = event.target.getAttribute('data-confirm');
            if (message && !window.confirm(message)) {
                event.preventDefault();
            }
        });
    })();
</script>
</body>
</html>
