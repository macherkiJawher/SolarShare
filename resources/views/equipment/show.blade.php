@extends('layouts.front')

@section('title', $equipment->name.' — SolarShare')

@section('content')
    @php
        $statusLabels = [
            \App\Models\Equipment::STATUS_DRAFT => $equipment->moderation_note ? 'À corriger' : 'Brouillon',
            \App\Models\Equipment::STATUS_PENDING => 'En attente de validation',
            \App\Models\Equipment::STATUS_AVAILABLE => 'Publié',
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
                        <img class="ss-detail-photo" src="{{ $equipment->image_url }}" data-fallback-src="{{ asset('images/equipment-placeholder.svg') }}" data-equipment-image alt="Photo de {{ $equipment->name }}">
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
    <section class="ss-section pt-0" aria-labelledby="equipment-reviews-title">
        <div class="container">
            <div class="ss-form-panel">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                    <div>
                        <span class="ss-section-kicker">Expériences de la communauté</span>
                        <h2 class="h3 mb-1" id="equipment-reviews-title">Avis des locataires</h2>
                        @if ($reviewCount > 0)
                            <p class="mb-0 text-secondary">
                                <span class="text-warning" aria-label="{{ number_format($averageRating, 1, ',', ' ') }} sur 5 étoiles">
                                    {{ str_repeat('★', (int) round($averageRating)) }}
                                </span>
                                <strong>{{ number_format($averageRating, 1, ',', ' ') }}/5</strong>
                                · {{ $reviewCount }} évaluation{{ $reviewCount === 1 ? '' : 's' }}
                            </p>
                        @else
                            <p class="mb-0 text-secondary">Aucune évaluation publiée pour le moment.</p>
                        @endif
                    </div>
                    <div class="small" aria-label="Répartition des notes">
                        @for ($rating = 5; $rating >= 1; $rating--)
                            <div class="d-flex align-items-center gap-2">
                                <span class="text-nowrap">{{ $rating }} étoile{{ $rating > 1 ? 's' : '' }}</span>
                                <span class="text-warning" aria-hidden="true">{{ str_repeat('★', $rating) }}</span>
                                <span class="text-secondary">({{ $ratingDistribution->get($rating) }})</span>
                            </div>
                        @endfor
                    </div>
                </div>

                @forelse ($reviews as $review)
                    <article class="border-top py-3">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <div>
                                <strong>{{ $review->reviewer->name }}</strong>
                                <span class="text-warning ms-2" role="img" aria-label="{{ $review->rating }} étoiles sur 5">
                                    {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                                </span>
                            </div>
                            <time class="small text-secondary" datetime="{{ $review->created_at->toDateString() }}">
                                {{ $review->created_at->format('d/m/Y') }}
                            </time>
                        </div>
                        @if ($review->comment)
                            <p class="mb-0 mt-2 text-break">{{ $review->comment }}</p>
                        @endif
                    </article>
                @empty
                    <div class="ss-empty-note">Pas encore d’avis publié pour cet équipement.</div>
                @endforelse

                @if ($reviews->hasPages())
                    <div class="pt-3">{{ $reviews->links('pagination::bootstrap-5') }}</div>
                @endif
            </div>
        </div>
    </section>
@endsection
