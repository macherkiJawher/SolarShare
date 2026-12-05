@extends('layouts.front')

@section('title', 'Demandes reçues — SolarShare')

@section('content')
    @php
        $statusLabels = [
            \App\Models\Reservation::STATUS_PENDING => 'En attente',
            \App\Models\Reservation::STATUS_ACCEPTED => 'Acceptée',
            \App\Models\Reservation::STATUS_REJECTED => 'Refusée',
            \App\Models\Reservation::STATUS_CANCELLED => 'Annulée',
            \App\Models\Reservation::STATUS_COMPLETED => 'Terminée',
        ];
    @endphp

    <section class="ss-page-heading">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
            <div>
                <span class="ss-section-kicker">Gestion des demandes</span>
                <h1 class="ss-section-title">Demandes reçues</h1>
                <p class="ss-section-copy mb-0">Consultez les demandes concernant vos équipements.</p>
            </div>
            <a class="btn btn-outline-success ss-button" href="{{ route('reservations.index') }}">Mes réservations</a>
        </div>
    </section>
    <section class="ss-section pt-0">
        <div class="container">
            <form class="ss-catalog-toolbar mb-4" method="GET" action="{{ route('reservations.received') }}">
                <label class="form-label mb-0" for="reservation-status">Filtrer par statut</label>
                <select class="form-select ss-filter-select" id="reservation-status" name="status">
                    <option value="">Tous les statuts</option>
                    @foreach (\App\Models\Reservation::STATUSES as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $statusLabels[$status] }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary ss-button" type="submit">Filtrer</button>
                @error('status')<span class="text-danger small">{{ $message }}</span>@enderror
            </form>

            @if ($reservations->isEmpty())
                <div class="ss-empty-panel">
                    <span class="ss-empty-icon" aria-hidden="true">▤</span>
                    <h2>Aucune demande reçue</h2>
                    <p>Les demandes concernant vos équipements apparaîtront ici.</p>
                    <a class="btn btn-outline-success ss-button" href="{{ route('equipment.mine') }}">Voir mes équipements</a>
                </div>
            @else
                <div class="row g-4">
                    @foreach ($reservations as $reservation)
                        <div class="col-12">
                            @include('reservations._card', ['reservation' => $reservation, 'mode' => 'received'])
                        </div>
                    @endforeach
                </div>
                <div class="mt-4">{{ $reservations->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </section>
@endsection
