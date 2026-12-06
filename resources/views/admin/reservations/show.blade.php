@extends('layouts.admin')

@section('title', 'Réservation #'.$reservation->id.' — SolarShare')
@section('page-title', 'Détail réservation')

@section('content')
    <div class="ss-admin-page-heading">
        <div>
            <span class="ss-section-kicker">Réservation #{{ $reservation->id }}</span>
            <h1>{{ $reservation->equipment?->name ?? 'Équipement supprimé' }}</h1>
            <p>Historique complet et interventions administratives.</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('admin.reservations.index') }}">← Retour à la liste</a>
    </div>

    <div class="row g-4">
        <div class="col-12">
            <section class="ss-admin-panel p-4">
                @include('reservations._renter-information', ['renter' => $reservation->renter])
            </section>
        </div>
        <div class="col-lg-7">
            <section class="ss-admin-panel p-4">
                <div class="d-flex justify-content-between align-items-start gap-3">
                    <h2 class="h4">Informations</h2>
                    @php
                        $badge = match ($reservation->status) {
                            \App\Models\Reservation::STATUS_PENDING => 'warning',
                            \App\Models\Reservation::STATUS_ACCEPTED => 'success',
                            \App\Models\Reservation::STATUS_REJECTED, \App\Models\Reservation::STATUS_CANCELLED => 'danger',
                            \App\Models\Reservation::STATUS_COMPLETED => 'info',
                        };
                    @endphp
                    <span class="badge text-bg-{{ $badge }}">{{ $reservation->status }}</span>
                </div>
                <dl class="row mt-3">
                    <dt class="col-sm-4">Locataire</dt><dd class="col-sm-8">{{ $reservation->renter?->name }} · {{ $reservation->renter?->email }}</dd>
                    <dt class="col-sm-4">Propriétaire</dt><dd class="col-sm-8">{{ $reservation->equipment?->owner?->name ?? '—' }} · {{ $reservation->equipment?->owner?->email ?? '' }}</dd>
                    <dt class="col-sm-4">Équipement</dt><dd class="col-sm-8">{{ $reservation->equipment?->name ?? 'Équipement supprimé' }}</dd>
                    <dt class="col-sm-4">Début</dt><dd class="col-sm-8">{{ $reservation->start_date->format('d/m/Y') }}</dd>
                    <dt class="col-sm-4">Fin exclusive</dt><dd class="col-sm-8">{{ $reservation->end_date->format('d/m/Y') }}</dd>
                    <dt class="col-sm-4">Durée</dt><dd class="col-sm-8">{{ $reservation->duration_in_days }} jour(s)</dd>
                    <dt class="col-sm-4">Prix journalier</dt><dd class="col-sm-8">{{ number_format((float) $reservation->daily_price, 2, ',', ' ') }} €</dd>
                    <dt class="col-sm-4">Prix total</dt><dd class="col-sm-8"><strong>{{ number_format((float) $reservation->total_price, 2, ',', ' ') }} €</strong></dd>
                    <dt class="col-sm-4">Créée le</dt><dd class="col-sm-8">{{ $reservation->created_at->format('d/m/Y à H:i') }}</dd>
                    <dt class="col-sm-4">Modifiée le</dt><dd class="col-sm-8">{{ $reservation->updated_at->format('d/m/Y à H:i') }}</dd>
                </dl>
                <h3 class="h6">Message du locataire</h3>
                <p>{{ $reservation->message ?: 'Aucun message transmis.' }}</p>
            </section>
        </div>
        <div class="col-lg-5">
            @if ($reservation->status === \App\Models\Reservation::STATUS_PENDING)
                <section class="ss-admin-panel p-4 mb-4">
                    <h2 class="h5">Décision administrative</h2>
                    <p class="small text-secondary">Les décisions sont consignées dans l’historique et communiquées aux personnes concernées.</p>
                    @foreach ([
                        ['accept', 'Accepter', 'success'],
                        ['reject', 'Refuser', 'danger'],
                    ] as [$action, $label, $buttonClass])
                        <form class="mb-3" method="POST" action="{{ route('admin.reservations.'.$action, $reservation) }}" onsubmit="return confirm('{{ $label }} cette réservation ?');">
                            @csrf
                            @method('PATCH')
                            <label class="form-label" for="reservation-{{ $action }}-reason">Motif pour {{ strtolower($label) }}</label>
                            <textarea id="reservation-{{ $action }}-reason" class="form-control @error('reason') is-invalid @enderror" name="reason" rows="2" minlength="10" maxlength="2000" required>{{ old('reason') }}</textarea>
                            @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <button class="btn btn-{{ $buttonClass }} mt-2" type="submit">{{ $label }} la réservation</button>
                        </form>
                    @endforeach
                </section>
            @elseif (
                $reservation->status === \App\Models\Reservation::STATUS_ACCEPTED
                && $reservation->end_date->toDateString() <= today()->toDateString()
            )
                <section class="ss-admin-panel p-4 mb-4">
                    <h2 class="h5">Clôturer la réservation</h2>
                    <form method="POST" action="{{ route('admin.reservations.complete', $reservation) }}" onsubmit="return confirm('Marquer cette réservation comme terminée ?');">
                        @csrf
                        @method('PATCH')
                        <label class="form-label" for="reservation-complete-reason">Motif administratif</label>
                        <textarea id="reservation-complete-reason" class="form-control @error('reason') is-invalid @enderror" name="reason" rows="3" minlength="10" maxlength="2000" required>{{ old('reason') }}</textarea>
                        @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <button class="btn btn-success mt-3" type="submit">Marquer comme terminée</button>
                    </form>
                </section>
            @endif
            @php
                $cancellable = $reservation->status === \App\Models\Reservation::STATUS_PENDING
                    || (
                        $reservation->status === \App\Models\Reservation::STATUS_ACCEPTED
                        && $reservation->start_date->toDateString() > today()->toDateString()
                    );
            @endphp
            @if ($cancellable)
                <section class="ss-admin-panel p-4 mb-4">
                    <h2 class="h5">Annulation administrative</h2>
                    <form method="POST" action="{{ route('admin.reservations.cancel', $reservation) }}" onsubmit="return confirm('Annuler cette réservation ? Cette action sera conservée dans l’audit.');">
                        @csrf
                        @method('PATCH')
                        <label class="form-label" for="cancel-reservation-reason">Motif obligatoire</label>
                        <textarea id="cancel-reservation-reason" class="form-control @error('reason') is-invalid @enderror" name="reason" rows="4" minlength="10" maxlength="2000" required>{{ old('reason') }}</textarea>
                        @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <button class="btn btn-danger mt-3" type="submit">Annuler la réservation</button>
                    </form>
                </section>
            @endif
            <section class="ss-admin-panel p-4">
                <h2 class="h5">Historique administratif</h2>
                @forelse ($reservation->adminActions->sortByDesc('created_at') as $action)
                    <article class="border-bottom py-3">
                        <strong>{{ $action->action }}</strong>
                        <p class="mb-1">{{ $action->reason }}</p>
                        <small class="text-secondary">Par {{ $action->admin?->name ?? 'Administrateur' }} · {{ $action->created_at->format('d/m/Y à H:i') }}</small>
                    </article>
                @empty
                    <div class="text-secondary">Aucune intervention administrative.</div>
                @endforelse
            </section>
        </div>
    </div>
@endsection
