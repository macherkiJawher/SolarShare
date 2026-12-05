@extends('layouts.admin')

@section('title', 'Utilisateurs — SolarShare')
@section('page-title', 'Utilisateurs')

@section('content')
    <div class="ss-admin-page-heading">
        <div>
            <span class="ss-section-kicker">Gestion de la communauté</span>
            <h1>Utilisateurs</h1>
            <p>Consultez les membres inscrits sur SolarShare.</p>
        </div>
    </div>
    <section class="ss-admin-panel">
        <div class="ss-admin-panel-heading">
            <div><h2>Liste des utilisateurs</h2><p>Recherchez et gérez les comptes de la communauté.</p></div>
            <span class="ss-count-pill">{{ $users->total() }} utilisateur(s)</span>
        </div>
        <form method="GET" action="{{ route('admin.users.index') }}" class="p-3 border-bottom">
            <div class="row g-2 align-items-end">
                <div class="col-lg-4">
                    <label class="form-label" for="user-search">Recherche</label>
                    <input id="user-search" class="form-control" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nom ou adresse e-mail">
                </div>
                <div class="col-sm-4 col-lg-2">
                    <label class="form-label" for="user-role">Rôle</label>
                    <select id="user-role" class="form-select" name="role">
                        <option value="">Tous</option>
                        <option value="user" @selected(($filters['role'] ?? '') === 'user')>Utilisateur</option>
                        <option value="admin" @selected(($filters['role'] ?? '') === 'admin')>Administrateur</option>
                    </select>
                </div>
                <div class="col-sm-4 col-lg-2">
                    <label class="form-label" for="user-state">État</label>
                    <select id="user-state" class="form-select" name="state">
                        <option value="">Tous</option>
                        <option value="active" @selected(($filters['state'] ?? '') === 'active')>Actif</option>
                        <option value="inactive" @selected(($filters['state'] ?? '') === 'inactive')>Désactivé</option>
                    </select>
                </div>
                <div class="col-sm-4 col-lg-2">
                    <label class="form-label" for="user-sort">Tri</label>
                    <select id="user-sort" class="form-select" name="sort">
                        <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Plus récent</option>
                        <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Plus ancien</option>
                    </select>
                </div>
                <div class="col-lg-2 d-grid">
                    <button class="btn btn-primary ss-button" type="submit">Filtrer</button>
                </div>
            </div>
        </form>
        <div class="ss-table-wrap">
            <table class="table ss-admin-table">
                <thead><tr><th>Utilisateur</th><th>Téléphone</th><th>Rôle</th><th>Équipements / Réservations</th><th>Inscription</th><th>État</th></tr></thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <strong>{{ $user->name }}</strong><br>
                                <a class="small" href="{{ route('admin.users.show', $user) }}">{{ $user->email }}</a>
                            </td>
                            <td>{{ $user->phone ?: '—' }}</td>
                            <td><span class="badge {{ $user->role === \App\Models\User::ROLE_ADMIN ? 'text-bg-dark' : 'text-bg-light' }}">{{ $user->role === \App\Models\User::ROLE_ADMIN ? 'Administrateur' : 'Utilisateur' }}</span></td>
                            <td>{{ $user->equipments_count }} / {{ $user->reservations_count }}</td>
                            <td>{{ $user->created_at->format('d/m/Y') }}</td>
                            <td>
                                <span class="badge {{ $user->is_active ? 'text-bg-success' : 'text-bg-danger' }}">{{ $user->is_active ? 'Actif' : 'Désactivé' }}</span>
                                <div class="mt-2"><a class="btn btn-outline-primary btn-sm" href="{{ route('admin.users.show', $user) }}">Voir</a></div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="ss-table-empty"><span aria-hidden="true">♙</span><strong>Aucun utilisateur à afficher</strong><small>Ajustez les filtres de recherche.</small></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="p-3">{{ $users->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>
@endsection
