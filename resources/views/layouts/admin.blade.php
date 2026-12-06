<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f2f6f3">
    <title>@yield('title', 'Administration — SolarShare')</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="ss-admin-body">
    <a class="visually-hidden-focusable ss-skip-link" href="#admin-main-content">Aller au contenu</a>

    <aside class="ss-admin-sidebar d-none d-lg-flex" aria-label="Navigation d’administration">
        <div class="ss-admin-brand">@include('partials.brand')</div>
        @include('admin.partials.sidebar-navigation')
    </aside>

    <div class="offcanvas offcanvas-start ss-admin-mobile-sidebar d-lg-none" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarLabel">
        <div class="offcanvas-header ss-admin-sidebar-head">
            <h2 class="offcanvas-title" id="adminSidebarLabel">@include('partials.brand')</h2>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Fermer le menu"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-0">
            @include('admin.partials.sidebar-navigation')
        </div>
    </div>

    <div class="ss-admin-main">
        <header class="ss-admin-topbar">
            <button class="btn ss-sidebar-toggle d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Ouvrir la navigation">
                <span aria-hidden="true">☰</span>
            </button>
            <div class="ss-admin-breadcrumb">@yield('eyebrow', 'Administration') <span>/</span> <strong>@yield('page-title', 'Vue d’ensemble')</strong></div>
            <div class="d-flex align-items-center gap-2">
                <div class="dropdown">
                    @include('partials.notifications-menu', ['notificationsMenuId' => 'adminNotificationsMenu'])
                </div>
                <div class="dropdown">
                    <button class="btn ss-admin-profile dropdown-toggle" id="adminProfileMenu" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="ss-avatar">{{ mb_substr(Auth::user()->name, 0, 1) }}</span>
                        <span class="d-none d-sm-inline">{{ Auth::user()->name }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end ss-dropdown" aria-labelledby="adminProfileMenu">
                        <li><span class="dropdown-item-text small text-secondary">Administrateur</span></li>
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Mon profil</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button class="dropdown-item" type="submit">Déconnexion</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        @if (session('status') || session('success') || session('error') || session('warning'))
            <div class="container-fluid ss-admin-flash" aria-live="polite">
                @foreach (['status' => 'success', 'success' => 'success', 'error' => 'danger', 'warning' => 'warning'] as $key => $type)
                    @if (session($key))
                        <div class="alert alert-{{ $type }} alert-dismissible fade show" role="status">
                            {{ session($key) }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif

        <main class="ss-admin-content" id="admin-main-content">
            @yield('content')
        </main>

        <footer class="ss-admin-footer">SolarShare · Administration</footer>
    </div>
</body>
</html>
