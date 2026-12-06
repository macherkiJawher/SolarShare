<div class="ss-admin-nav-content">
    <div class="ss-admin-label">ESPACE ADMINISTRATEUR</div>
    <nav class="ss-admin-nav" aria-label="Navigation d’administration">
        <a class="ss-admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
            <span class="ss-nav-icon" aria-hidden="true">⌂</span> Vue d’ensemble
        </a>
        <a class="ss-admin-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
            <span class="ss-nav-icon" aria-hidden="true">♙</span> Utilisateurs
        </a>
        <a class="ss-admin-nav-link {{ request()->routeIs('admin.equipment.*') ? 'active' : '' }}" href="{{ route('admin.equipment.index') }}">
            <span class="ss-nav-icon" aria-hidden="true">▦</span> Équipements
        </a>
        <a class="ss-admin-nav-link {{ request()->routeIs('admin.reservations.*') ? 'active' : '' }}" href="{{ route('admin.reservations.index') }}">
            <span class="ss-nav-icon" aria-hidden="true">▤</span> Réservations
        </a>
        <a class="ss-admin-nav-link {{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}" href="{{ route('admin.reviews.index') }}">
            <span class="ss-nav-icon" aria-hidden="true">★</span> Avis
        </a>
    </nav>
    <div class="ss-admin-sidebar-bottom mt-auto">
        <div class="ss-admin-help">
            <span class="ss-help-dot"></span>
            <div><strong>Plateforme active</strong><small>Mode de prévisualisation</small></div>
        </div>
        <a class="ss-admin-nav-link" href="{{ route('front.home') }}"><span class="ss-nav-icon" aria-hidden="true">↗</span> Voir le site</a>
    </div>
</div>
