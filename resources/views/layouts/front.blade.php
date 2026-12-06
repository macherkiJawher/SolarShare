<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f5f8f6">
    <title>@yield('title', 'SolarShare — L’énergie en partage')</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="ss-front-body">
    <a class="visually-hidden-focusable ss-skip-link" href="#main-content">Aller au contenu</a>

    <nav class="navbar navbar-expand-lg ss-navbar sticky-top" aria-label="Navigation principale">
        <div class="container">
            @include('partials.brand')

            <button class="navbar-toggler ss-nav-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#frontNavigation" aria-controls="frontNavigation" aria-expanded="false" aria-label="Ouvrir le menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="frontNavigation">
                <ul class="navbar-nav mx-auto ss-main-nav">
                    <li class="nav-item"><a class="nav-link" href="{{ route('front.home') }}">Accueil</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('equipment.index') }}">Équipements</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('assistant.index') }}">Assistant</a></li>
                </ul>

                <ul class="navbar-nav align-items-lg-center gap-lg-2">
                    @guest
                        <li class="nav-item"><a class="nav-link ss-login-link" href="{{ route('login') }}">Connexion</a></li>
                        <li class="nav-item"><a class="btn btn-primary ss-nav-cta" href="{{ route('register') }}">Créer un compte</a></li>
                    @else
                        <li class="nav-item dropdown ss-notifications-nav-item">
                            @include('partials.notifications-menu', ['notificationsMenuId' => 'frontNotificationsMenu'])
                        </li>
                        @if (Auth::user()->role === \App\Models\User::ROLE_ADMIN)
                            <li class="nav-item"><a class="nav-link" href="{{ route('admin.dashboard') }}">Administration</a></li>
                        @endif
                        <li class="nav-item dropdown">
                            <button class="btn ss-user-menu dropdown-toggle" id="frontUserMenu" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="ss-avatar">{{ mb_substr(Auth::user()->name, 0, 1) }}</span>
                                <span class="d-none d-xl-inline">{{ Auth::user()->name }}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end ss-dropdown" aria-labelledby="frontUserMenu">
                                <li><a class="dropdown-item" href="{{ route('home') }}">Mon espace</a></li>
                                <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Mon profil</a></li>
                                <li><a class="dropdown-item" href="{{ route('equipment.mine') }}">Mes équipements</a></li>
                                <li><a class="dropdown-item" href="{{ route('equipment.create') }}">Ajouter un équipement</a></li>
                                <li><a class="dropdown-item" href="{{ route('reservations.index') }}">Mes réservations</a></li>
                                <li><a class="dropdown-item" href="{{ route('reservations.received') }}">Demandes reçues</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button class="dropdown-item" type="submit">Déconnexion</button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    @if (session('status') || session('success') || session('error') || session('warning'))
        <div class="container ss-flash-region" aria-live="polite">
            @foreach (['status' => 'success', 'success' => 'success', 'error' => 'danger', 'warning' => 'warning'] as $key => $type)
                @if (session($key))
                    <div class="alert alert-{{ $type }} alert-dismissible fade show ss-flash" role="status">
                        {{ session($key) }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                    </div>
                @endif
            @endforeach
        </div>
    @endif

    <main id="main-content">
        @yield('content')
    </main>

    <footer class="ss-footer">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <span class="ss-footer-mark" aria-hidden="true">☼</span>
                <span class="fw-semibold">SolarShare</span>
                <span class="ss-footer-separator">·</span>
                <span>Les équipements énergétiques se partagent.</span>
            </div>
            <span class="ss-footer-copy">© {{ date('Y') }} SolarShare</span>
        </div>
    </footer>
</body>
</html>
