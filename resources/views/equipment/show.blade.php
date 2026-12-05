@extends('layouts.front')

@section('title', $equipment->name.' — SolarShare')

@section('content')
    @php
        $statusLabels = [
            \App\Models\Equipment::STATUS_DRAFT => 'Brouillon',
            \App\Models\Equipment::STATUS_PENDING => 'En attente de validation',
            \App\Models\Equipment::STATUS_AVAILABLE => 'Disponible',
            \App\Models\Equipment::STATUS_UNAVAILABLE => 'Indisponible',
            \App\Models\Equipment::STATUS_SUSPENDED => 'Suspendu',
        ];
    @endphp

    <section class="ss-page-heading">
        <div class="container">
            <a class="ss-back-link" href="{{ route('equipment.index') }}">← Retour au catalogue</a>
        </div>
    </section>
    <section class="ss-section pt-0">
        <div class="container">
            <div class="row g-4 g-lg-5 align-items-start">
                <div class="col-lg-7">
                    <div class="ss-detail-art">
                        <img class="ss-detail-photo" src="{{ $equipment->image_url }}" alt="Photo de {{ $equipment->name }}">
                        <span class="ss-equipment-category">{{ $equipment->category }}</span>
                    </div>
                </div>
                <div class="col-lg-5">
                    <span class="ss-section-kicker">Proposé par {{ $equipment->owner->name }}</span>
                    <h1 class="ss-detail-title">{{ $equipment->name }}</h1>
                    <p class="ss-section-copy">{{ $equipment->description }}</p>
                    <div class="ss-detail-price">
                        <strong>{{ number_format((float) $equipment->daily_price, 2, ',', ' ') }} €</strong>
                        <span> / jour</span>
                    </div>
                    <div class="ss-detail-facts">
                        <div><span>Puissance</span><strong>{{ $equipment->power_watt ? number_format($equipment->power_watt, 0, ',', ' ').' W' : 'Non renseignée' }}</strong></div>
                        <div><span>Localisation</span><strong>{{ $equipment->location }}</strong></div>
                        <div><span>Catégorie</span><strong>{{ $equipment->category }}</strong></div>
                        @if ($equipment->brand)
                            <div><span>Marque</span><strong>{{ $equipment->brand }}</strong></div>
                        @endif
                    </div>

                    @can('update', $equipment)
                        <div class="ss-empty-note mt-4">Statut : {{ $statusLabels[$equipment->status] ?? $equipment->status }}.</div>
                        <a class="btn btn-primary ss-button mt-3" href="{{ route('equipment.edit', $equipment) }}">Modifier mon équipement</a>
                    @endif
                    @if ($equipment->status === \App\Models\Equipment::STATUS_AVAILABLE)
                        @auth
                            @if ((string) auth()->id() !== (string) $equipment->owner_id)
                                @can('create', [\App\Models\Reservation::class, $equipment])
                                    <a class="btn btn-primary ss-button mt-3" href="{{ route('reservations.create', $equipment) }}">Demander une réservation</a>
                                @endcan
                            @endif
                        @else
                            <a class="btn btn-primary ss-button mt-3" href="{{ route('login') }}">Connectez-vous pour réserver</a>
                        @endauth
                    @endif
                    <a class="btn btn-outline-success ss-button mt-3" href="{{ route('equipment.index') }}">Continuer l’exploration</a>
                </div>
            </div>
        </div>
    </section>
@endsection
