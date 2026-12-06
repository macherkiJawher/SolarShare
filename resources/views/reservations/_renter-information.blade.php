@php
    $nameParts = collect(preg_split('/\s+/', trim($renter->name)) ?: [])->filter();
    $initials = $nameParts->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp

<section class="ss-renter-information mt-4" aria-labelledby="renter-information-title">
    <h3 class="h6 mb-3" id="renter-information-title">Informations sur le locataire</h3>
    <div class="d-flex align-items-center gap-3 mb-3">
        <span class="ss-renter-avatar" aria-hidden="true">{{ $initials }}</span>
        <div>
            <strong>{{ $renter->name }}</strong>
            <div class="small text-secondary">Membre depuis {{ $renter->created_at->format('d/m/Y') }}</div>
        </div>
    </div>
    <dl class="row small mb-3">
        <dt class="col-sm-4">E-mail</dt>
        <dd class="col-sm-8">
            @if ($renter->hasVerifiedEmail())
                {{ $renter->email }} <span class="badge text-bg-success">Vérifié</span>
            @else
                Adresse non vérifiée
            @endif
        </dd>
        <dt class="col-sm-4">Téléphone</dt>
        <dd class="col-sm-8">{{ $renter->phone ?: 'Non renseigné' }}</dd>
        <dt class="col-sm-4">Localisation</dt>
        <dd class="col-sm-8">{{ $renter->address ?: 'Non renseignée' }}</dd>
    </dl>
    <div class="row g-2">
        <div class="col-6 col-lg-3"><span class="ss-renter-stat"><strong>{{ $renter->reservations_count }}</strong><small>Réservations</small></span></div>
        <div class="col-6 col-lg-3"><span class="ss-renter-stat"><strong>{{ $renter->completed_reservations_count }}</strong><small>Terminées</small></span></div>
        <div class="col-6 col-lg-3"><span class="ss-renter-stat"><strong>{{ $renter->cancelled_reservations_count }}</strong><small>Annulées</small></span></div>
        <div class="col-6 col-lg-3"><span class="ss-renter-stat"><strong>{{ $renter->published_reviews_count }}</strong><small>Avis publiés</small></span></div>
    </div>
    <p class="small text-secondary mt-3 mb-0">Note moyenne reçue : non renseignée — SolarShare ne suit pas encore de note personnelle du locataire.</p>
</section>
