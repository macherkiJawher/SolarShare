@extends('layouts.admin')

@section('title', 'Réservations — SolarShare')
@section('page-title', 'Réservations')

@section('content')
    <div class="ss-admin-page-heading">
        <div>
            <span class="ss-section-kicker">Suivi des échanges</span>
            <h1>Réservations</h1>
            <p>Consultez les demandes de partage et leur statut.</p>
        </div>
    </div>
    <section class="ss-admin-panel">
        <div class="ss-admin-panel-heading">
            <div><h2>Liste des réservations</h2><p>Supervisez les demandes de partage enregistrées.</p></div>
            <span class="ss-count-pill">{{ $counts['total'] }} réservation(s)</span>
        </div>
        <div class="row g-2 p-3 border-bottom">
            @foreach ([
                \App\Models\Reservation::STATUS_PENDING => ['En attente', 'warning', 'PENDING'],
                \App\Models\Reservation::STATUS_ACCEPTED => ['Acceptées', 'success', 'ACCEPTED'],
                \App\Models\Reservation::STATUS_REJECTED => ['Refusées', 'danger', 'REJECTED'],
                \App\Models\Reservation::STATUS_CANCELLED => ['Annulées', 'secondary', 'CANCELLED'],
                \App\Models\Reservation::STATUS_COMPLETED => ['Terminées', 'info', 'COMPLETED'],
            ] as $status => $meta)
                <div class="col-6 col-lg">
                    <a class="d-block text-decoration-none border rounded p-2" href="{{ route('admin.reservations.index', ['status' => $status]) }}">
                        <span class="d-block small text-secondary">{{ $meta[0] }}</span>
                        <strong>{{ $counts[$meta[2]] }}</strong>
                    </a>
                </div>
            @endforeach
        </div>
        <form method="GET" action="{{ route('admin.reservations.index') }}" class="p-3 border-bottom">
            <div class="row g-2 align-items-end">
                <div class="col-lg-3">
                    <label class="form-label" for="reservation-search">Recherche</label>
                    <input id="reservation-search" class="form-control" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Locataire ou équipement">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="reservation-status">Statut</label>
                    <select id="reservation-status" class="form-select" name="status">
                        <option value="">Tous</option>
                        @foreach (\App\Models\Reservation::STATUSES as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="reservation-start">À partir du</label>
                    <input id="reservation-start" class="form-control" type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="reservation-end">Fin avant le</label>
                    <input id="reservation-end" class="form-control" type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}">
                </div>
                <div class="col-sm-6 col-lg-1">
                    <label class="form-label" for="reservation-sort">Tri</label>
                    <select id="reservation-sort" class="form-select" name="sort">
                        <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Récent</option>
                        <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Ancien</option>
                    </select>
                </div>
                <div class="col-lg-2 d-grid">
                    <button class="btn btn-primary ss-button" type="submit">Filtrer</button>
                </div>
            </div>
        </form>
        <div class="ss-table-wrap">
            <table class="table ss-admin-table">
                <thead><tr><th>Référence</th><th>Équipement</th><th>Locataire</th><th>Propriétaire</th><th>Dates</th><th>Total</th><th>Statut</th></tr></thead>
                <tbody>
                    @forelse ($reservations as $reservation)
                        <tr>
                            <td><strong>#{{ $reservation->id }}</strong><br><small class="text-secondary">{{ $reservation->created_at->format('d/m/Y') }}</small></td>
                            <td>{{ $reservation->equipment?->name ?? 'Équipement supprimé' }}<br><small class="text-secondary">{{ $reservation->equipment?->category }}</small></td>
                            <td>{{ $reservation->renter?->name }}<br><small class="text-secondary">{{ $reservation->renter?->email }}</small></td>
                            <td>{{ $reservation->equipment?->owner?->name ?? '—' }}</td>
                            <td>{{ $reservation->start_date->format('d/m/Y') }} → {{ $reservation->end_date->format('d/m/Y') }}</td>
                            <td>{{ number_format((float) $reservation->total_price, 2, ',', ' ') }} €</td>
                            <td>
                                @php
                                    $badge = match ($reservation->status) {
                                        \App\Models\Reservation::STATUS_PENDING => 'warning',
                                        \App\Models\Reservation::STATUS_ACCEPTED => 'success',
                                        \App\Models\Reservation::STATUS_REJECTED, \App\Models\Reservation::STATUS_CANCELLED => 'danger',
                                        \App\Models\Reservation::STATUS_COMPLETED => 'info',
                                    };
                                @endphp
                                <span class="badge text-bg-{{ $badge }}">{{ $reservation->status }}</span>
                                <div class="mt-2"><a class="btn btn-outline-primary btn-sm" href="{{ route('admin.reservations.show', $reservation) }}">Voir</a></div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="ss-table-empty"><span aria-hidden="true">▤</span><strong>Aucune réservation à afficher</strong><small>Ajustez les filtres de recherche.</small></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($reservations->hasPages())
            <div class="p-3">{{ $reservations->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>
@endsection
