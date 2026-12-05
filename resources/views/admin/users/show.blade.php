@extends('layouts.admin')

@section('title', $user->name.' — Utilisateur')
@section('page-title', 'Détail utilisateur')

@section('content')
    <div class="ss-admin-page-heading">
        <div>
            <span class="ss-section-kicker">Gestion des membres</span>
            <h1>{{ $user->name }}</h1>
            <p>Informations du compte et historiques associés.</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('admin.users.index') }}">← Retour à la liste</a>
    </div>

    <section class="ss-admin-panel p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <dl class="row mb-0 flex-grow-1">
                <dt class="col-sm-3">Nom</dt><dd class="col-sm-9">{{ $user->name }}</dd>
                <dt class="col-sm-3">E-mail</dt><dd class="col-sm-9">{{ $user->email }}</dd>
                <dt class="col-sm-3">Téléphone</dt><dd class="col-sm-9">{{ $user->phone ?: 'Non renseigné' }}</dd>
                <dt class="col-sm-3">Adresse</dt><dd class="col-sm-9">{{ $user->address ?: 'Non renseignée' }}</dd>
                <dt class="col-sm-3">Rôle</dt><dd class="col-sm-9"><span class="badge {{ $user->role === \App\Models\User::ROLE_ADMIN ? 'text-bg-dark' : 'text-bg-light' }}">{{ $user->role === \App\Models\User::ROLE_ADMIN ? 'Administrateur' : 'Utilisateur' }}</span></dd>
                <dt class="col-sm-3">Inscription</dt><dd class="col-sm-9">{{ $user->created_at->format('d/m/Y à H:i') }}</dd>
                <dt class="col-sm-3">État</dt><dd class="col-sm-9"><span class="badge {{ $user->is_active ? 'text-bg-success' : 'text-bg-danger' }}">{{ $user->is_active ? 'Actif' : 'Désactivé' }}</span></dd>
            </dl>
            <div>
                @if ($user->is_active)
                    @can('deactivate', $user)
                        <form method="POST" action="{{ route('admin.users.deactivate', $user) }}" onsubmit="return confirm('Désactiver ce compte ? Ses sessions actives seront invalidées.');">
                            @csrf @method('PATCH')
                            <button class="btn btn-outline-danger" type="submit">Désactiver le compte</button>
                        </form>
                    @else
                        <button class="btn btn-outline-secondary" type="button" disabled>Auto-désactivation impossible</button>
                    @endcan
                @else
                    @can('reactivate', $user)
                        <form method="POST" action="{{ route('admin.users.reactivate', $user) }}" onsubmit="return confirm('Réactiver ce compte ?');">
                            @csrf @method('PATCH')
                            <button class="btn btn-success" type="submit">Réactiver le compte</button>
                        </form>
                    @endcan
                @endif
            </div>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-xl-6">
            <section class="ss-admin-panel">
                <div class="ss-admin-panel-heading"><div><h2>Équipements</h2><p>{{ $user->equipments_count }} équipement(s)</p></div></div>
                <div class="ss-table-wrap">
                    <table class="table ss-admin-table">
                        <thead><tr><th>Nom</th><th>Catégorie</th><th>Prix</th><th>Statut</th></tr></thead>
                        <tbody>
                            @forelse ($equipments as $equipment)
                                <tr>
                                    <td><strong>{{ $equipment->name }}</strong><br><small class="text-secondary">{{ $equipment->created_at->format('d/m/Y') }}</small></td>
                                    <td>{{ $equipment->category }}</td>
                                    <td>{{ number_format((float) $equipment->daily_price, 2, ',', ' ') }} €</td>
                                    <td>{{ $equipment->status }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4"><div class="ss-table-empty"><strong>Aucun équipement</strong></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($equipments->hasPages())<div class="p-3">{{ $equipments->links('pagination::bootstrap-5') }}</div>@endif
            </section>
        </div>
        <div class="col-xl-6">
            <section class="ss-admin-panel">
                <div class="ss-admin-panel-heading"><div><h2>Réservations</h2><p>{{ $user->reservations_count }} réservation(s)</p></div></div>
                <div class="ss-table-wrap">
                    <table class="table ss-admin-table">
                        <thead><tr><th>Équipement</th><th>Dates</th><th>Prix total</th><th>Statut</th></tr></thead>
                        <tbody>
                            @forelse ($reservations as $reservation)
                                <tr>
                                    <td>{{ $reservation->equipment?->name ?? 'Équipement supprimé' }}</td>
                                    <td>{{ $reservation->start_date->format('d/m/Y') }} → {{ $reservation->end_date->format('d/m/Y') }}</td>
                                    <td>{{ number_format((float) $reservation->total_price, 2, ',', ' ') }} €</td>
                                    <td>{{ $reservation->status }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4"><div class="ss-table-empty"><strong>Aucune réservation</strong></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($reservations->hasPages())<div class="p-3">{{ $reservations->links('pagination::bootstrap-5') }}</div>@endif
            </section>
        </div>
    </div>
@endsection
