@extends('layouts.front')

@section('title', 'Détail de réservation — SolarShare')

@section('content')
    <section class="ss-page-heading">
        <div class="container">
            <a class="ss-back-link" href="{{ route((string) auth()->id() === (string) $reservation->renter_id ? 'reservations.index' : 'reservations.received') }}">← Retour aux réservations</a>
        </div>
    </section>
    <section class="ss-section pt-0">
        <div class="container">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <div>
                    <span class="ss-section-kicker">Réservation #{{ $reservation->getKey() }}</span>
                    <h1 class="ss-section-title mb-0">{{ $reservation->equipment->name }}</h1>
                </div>
                @include('reservations._status', ['reservation' => $reservation])
            </div>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row g-4 align-items-start">
                <div class="col-lg-5">
                    <div class="ss-detail-art">
                        <img class="ss-detail-photo" src="{{ $reservation->equipment->image_url }}" data-fallback-src="{{ asset('images/equipment-placeholder.svg') }}" data-equipment-image alt="Photo de {{ $reservation->equipment->name }}">
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="ss-form-panel">
                        @if ((string) auth()->id() !== (string) $reservation->renter_id)
                            @include('reservations._renter-information', ['renter' => $reservation->renter])
                            <hr class="my-4">
                        @endif
                        <div class="row g-4">
                            <div class="col-sm-6">
                                <span class="d-block small text-secondary">Propriétaire</span>
                                <strong>{{ $reservation->equipment->owner->name }}</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="d-block small text-secondary">Locataire</span>
                                <strong>{{ $reservation->renter->name }}</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="d-block small text-secondary">Début</span>
                                <strong>{{ $reservation->start_date->format('d/m/Y') }}</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="d-block small text-secondary">Fin (exclusive)</span>
                                <strong>{{ $reservation->end_date->format('d/m/Y') }}</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="d-block small text-secondary">Durée</span>
                                <strong>{{ $reservation->duration_in_days }} jour(s)</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="d-block small text-secondary">Prix journalier enregistré</span>
                                <strong>{{ number_format((float) $reservation->daily_price, 2, ',', ' ') }} €</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="d-block small text-secondary">Prix total</span>
                                <strong>{{ number_format((float) $reservation->total_price, 2, ',', ' ') }} €</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="d-block small text-secondary">Demande créée le</span>
                                <strong>{{ $reservation->created_at->format('d/m/Y à H:i') }}</strong>
                            </div>
                            <div class="col-12">
                                <span class="d-block small text-secondary">Message</span>
                                <p class="mb-0">{{ $reservation->message ?: 'Aucun message transmis.' }}</p>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            @include('reservations._actions', [
                                'reservation' => $reservation,
                                'mode' => (string) auth()->id() === (string) $reservation->renter_id ? 'mine' : 'received',
                            ])
                        </div>
                    </div>
                    <p class="small text-secondary mt-3 mb-0">La date de fin est exclue du calcul : du 12 au 13 correspond à une journée de location.</p>
                </div>
            </div>

            @if ((string) auth()->id() === (string) $reservation->renter_id
                && $reservation->status === \App\Models\Reservation::STATUS_COMPLETED)
                <section class="ss-form-panel mt-4" aria-labelledby="reservation-review-title">
                    <h2 class="h4" id="reservation-review-title">Votre avis sur cet équipement</h2>
                    @if ($reservation->review)
                        <div class="alert alert-{{ $reservation->review->status === \App\Models\Review::STATUS_PUBLISHED ? 'success' : 'info' }} mb-0">
                            @if ($reservation->review->status === \App\Models\Review::STATUS_PENDING)
                                Votre avis a été envoyé et attend sa modération.
                            @elseif ($reservation->review->status === \App\Models\Review::STATUS_PUBLISHED)
                                Votre avis a été publié.
                            @else
                                Votre avis a été masqué après modération.
                                @if ($reservation->review->moderation_note)
                                    <p class="mb-0 mt-2"><strong>Motif :</strong> {{ $reservation->review->moderation_note }}</p>
                                @endif
                            @endif
                        </div>
                    @else
                        @can('create', [\App\Models\Review::class, $reservation])
                        <form class="mt-3" method="POST" action="{{ route('reservations.reviews.store', $reservation) }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="review-rating">Votre note</label>
                                <select class="form-select @error('rating') is-invalid @enderror" id="review-rating" name="rating" required>
                                    <option value="">Choisir une note</option>
                                    @for ($rating = 5; $rating >= 1; $rating--)
                                        <option value="{{ $rating }}" @selected((string) old('rating') === (string) $rating)>
                                            {{ $rating }} étoile{{ $rating > 1 ? 's' : '' }}
                                        </option>
                                    @endfor
                                </select>
                                @error('rating') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="review-comment">Commentaire <span class="text-secondary">(facultatif)</span></label>
                                <textarea class="form-control @error('comment') is-invalid @enderror" id="review-comment" name="comment" rows="4" maxlength="2000">{{ old('comment') }}</textarea>
                                @error('comment') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <button class="btn btn-primary ss-button" type="submit">Envoyer pour modération</button>
                        </form>
                        @endcan
                    @endif
                </section>
            @endif
        </div>
    </section>
@endsection
