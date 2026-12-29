<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f3d2e">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex">
    <meta name="googlebot" content="noindex, nofollow, noarchive, nosnippet, noimageindex">
    <title>@yield('title', 'Agri Staff') · Agri Staff Bulk Data Feeder</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('assets/img/favicon.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('assets/img/apple-touch-icon.png') }}" sizes="180x180">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('assets/css/app.css') }}" rel="stylesheet">
</head>
@php
    $displayName = auth()->user()->full_name ?: auth()->user()->username;
    $initials = collect(preg_split('/\s+/', trim($displayName)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp
<body>
<div class="app-shell">
    <div class="sidebar-backdrop" data-menu-close hidden></div>
    <aside class="sidebar" id="appSidebar">
        <div class="sidebar-brandbar">
            <a class="brand-lockup" href="{{ route('dashboard') }}">
                <img src="{{ asset('assets/img/logo.png') }}" alt="Agri Staff Logo">
                <span>
                    <span class="brand-title">Agri Staff</span>
                    <span class="brand-sub">Staff directory console</span>
                </span>
            </a>
            <button class="sidebar-close" type="button" data-menu-close aria-label="Close menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="user-chip">
            <span class="user-avatar">{{ $initials ?: 'A' }}</span>
            <span class="user-meta">
                <strong>{{ $displayName }}</strong>
                <span>{{ auth()->user()->roleLabel() }}</span>
            </span>
        </div>
        <nav class="sidebar-nav" aria-label="Main">
            <section class="nav-group">
                <div class="nav-label">Workspace</div>
                @canperm('dashboard.view')
                    <a class="side-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                        <span class="nav-ico"><i class="bi bi-speedometer2"></i></span>
                        <span>Dashboard</span>
                    </a>
                @endcanperm
                @canperm('contacts.view')
                    <a class="side-link {{ request()->routeIs('contacts.*') ? 'active' : '' }}" href="{{ route('contacts.index') }}">
                        <span class="nav-ico"><i class="bi bi-people"></i></span>
                        <span>Contacts</span>
                    </a>
                @endcanperm
                @canperm('imports.view')
                    <a class="side-link {{ request()->routeIs('import.*') ? 'active' : '' }}" href="{{ route('import.index') }}">
                        <span class="nav-ico"><i class="bi bi-cloud-arrow-up"></i></span>
                        <span>Import</span>
                    </a>
                @endcanperm
            </section>
            <section class="nav-group">
                <div class="nav-label">Directory setup</div>
                @canperm('references.view')
                    <a class="side-link {{ request()->routeIs('references.index') ? 'active' : '' }}" href="{{ route('references.index') }}">
                        <span class="nav-ico"><i class="bi bi-tags"></i></span>
                        <span>References</span>
                    </a>
                @endcanperm
                @canperm('references.merge')
                    <a class="side-link {{ request()->routeIs('references.merge') ? 'active' : '' }}" href="{{ route('references.merge') }}">
                        <span class="nav-ico"><i class="bi bi-intersect"></i></span>
                        <span>Merge</span>
                    </a>
                @endcanperm
                @canperm('contacts.view')
                    <a class="side-link {{ request()->routeIs('hierarchy.*') ? 'active' : '' }}" href="{{ route('hierarchy.index') }}">
                        <span class="nav-ico"><i class="bi bi-diagram-3"></i></span>
                        <span>Hierarchy</span>
                    </a>
                @endcanperm
            </section>
            <section class="nav-group">
                <div class="nav-label">Monitor</div>
                @canperm('insights.view')
                    <a class="side-link {{ request()->routeIs('insights') ? 'active' : '' }}" href="{{ route('insights') }}">
                        <span class="nav-ico"><i class="bi bi-bar-chart"></i></span>
                        <span>Insights</span>
                    </a>
                @endcanperm
                @canperm('versions.view')
                    <a class="side-link {{ request()->routeIs('versions.*') ? 'active' : '' }}" href="{{ route('versions.index') }}">
                        <span class="nav-ico"><i class="bi bi-clock-history"></i></span>
                        <span>Versions</span>
                    </a>
                @endcanperm
                @canperm('api.docs')
                    <a class="side-link {{ request()->routeIs('api.docs') ? 'active' : '' }}" href="{{ route('api.docs') }}">
                        <span class="nav-ico"><i class="bi bi-code-slash"></i></span>
                        <span>API docs</span>
                    </a>
                @endcanperm
            </section>
            @canperm('users.manage')
                <section class="nav-group">
                    <div class="nav-label">Administration</div>
                    <a class="side-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                        <span class="nav-ico"><i class="bi bi-person-gear"></i></span>
                        <span>Users</span>
                    </a>
                    <a class="side-link {{ request()->routeIs('api-tokens.*') ? 'active' : '' }}" href="{{ route('api-tokens.index') }}">
                        <span class="nav-ico"><i class="bi bi-key"></i></span>
                        <span>API tokens</span>
                    </a>
                    <a class="side-link {{ request()->routeIs('logs.*') ? 'active' : '' }}" href="{{ route('logs.index') }}">
                        <span class="nav-ico"><i class="bi bi-journal-text"></i></span>
                        <span>Logs</span>
                    </a>
                </section>
            @endcanperm
        </nav>
        <form class="signout" method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn signout-btn w-100"><i class="bi bi-box-arrow-right me-1"></i>Sign out</button>
        </form>
    </aside>
    <div class="content">
        <div class="topbar">
            <button class="btn btn-outline-success btn-sm menu-toggle" type="button" data-menu-toggle aria-label="Open menu" aria-controls="appSidebar">
                <i class="bi bi-list"></i>
            </button>
            <div class="topbar-brand">
                <strong>Agri Staff</strong>
                <span>{{ auth()->user()->username }}</span>
            </div>
        </div>
        <main class="page-wrap">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            @yield('content')
        </main>
        <footer class="site-footer">
            <p class="mb-1">Developed by: <strong>Television and Farm Broadcasting Service</strong></p>
            <p class="mb-1">National Agriculture Information and Communication Center</p>
            <p class="mb-0">&copy; {{ date('Y') }} Agri Staff Bulk Data Feeder. All rights reserved.</p>
        </footer>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
<script src="{{ asset('assets/js/app.js') }}"></script>
<script src="{{ asset('assets/js/search-select.js') }}"></script>
@stack('scripts')
</body>
</html>
