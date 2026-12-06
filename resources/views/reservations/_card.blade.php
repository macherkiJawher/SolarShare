<article class="card ss-reservation-card">
    <div class="row g-0">
        <div class="col-md-4">
            <img class="ss-reservation-photo" src="{{ $reservation->equipment->image_url }}" data-fallback-src="{{ asset('images/equipment-placeholder.svg') }}" data-equipment-image alt="Photo de {{ $reservation->equipment->name }}" loading="lazy">
        </div>
        <div class="col-md-8">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <h2 class="h5 mb-0">
                        <a class="ss-reservation-title" href="{{ route('reservations.show', $reservation) }}">{{ $reservation->equipment->name }}</a>
                    </h2>
                    @include('reservations._status', ['reservation' => $reservation])
                </div>
                <p class="text-secondary mt-2 mb-3">
                    {{ $mode === 'received' ? 'Locataire' : 'Propriétaire' }} :
                    {{ $mode === 'received' ? $reservation->renter->name : $reservation->equipment->owner->name }}
                </p>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <span class="d-block small text-secondary">Période demandée</span>
                        <strong>{{ $reservation->start_date->format('d/m/Y') }} → {{ $reservation->end_date->format('d/m/Y') }}</strong>
                        <span class="d-block small text-secondary">{{ $reservation->duration_in_days }} jour(s), date de fin exclue</span>
                    </div>
                    <div class="col-sm-6">
                        <span class="d-block small text-secondary">Prix</span>
                        <strong>{{ number_format((float) $reservation->total_price, 2, ',', ' ') }} €</strong>
                        <span class="d-block small text-secondary">{{ number_format((float) $reservation->daily_price, 2, ',', ' ') }} € / jour</span>
                    </div>
                </div>
                @if ($mode === 'received')
                    @include('reservations._renter-information', ['renter' => $reservation->renter])
                @endif
                <p class="small text-secondary mt-3 mb-1">Demande créée le {{ $reservation->created_at->format('d/m/Y à H:i') }}</p>
                @if ($reservation->message)
                    <p class="small mb-0"><strong>Message du locataire :</strong> {{ $reservation->message }}</p>
                @endif

                <div class="d-flex flex-wrap align-items-center gap-2 mt-4">
                    <a class="btn btn-outline-success btn-sm" href="{{ route('reservations.show', $reservation) }}">Détails</a>
                    @include('reservations._actions', ['reservation' => $reservation, 'mode' => $mode])
                </div>
            </div>
        </div>
    </div>
</article>
