@extends('layouts.front')

@section('title', 'Mon espace — SolarShare')

@section('content')
    <section class="ss-page-heading">
        <div class="container">
            <span class="ss-section-kicker">Espace membre</span>
            <h1 class="ss-section-title">Bonjour, {{ Auth::user()->name }}</h1>
            <p class="ss-section-copy mb-0">Retrouvez ici vos activités et les services SolarShare.</p>
        </div>
    </section>
    <section class="ss-section pt-0">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <a class="ss-member-card" href="{{ route('profile.edit') }}">
                        <span class="ss-member-card-icon" aria-hidden="true">♙</span>
                        <span><strong>Mon profil</strong><small>Consulter vos informations de compte</small></span>
                        <span class="ms-auto" aria-hidden="true">→</span>
                    </a>
                </div>
                <div class="col-lg-4">
                    <a class="ss-member-card" href="{{ route('reservations.index') }}">
                        <span class="ss-member-card-icon" aria-hidden="true">▤</span>
                        <span><strong>Mes réservations</strong><small>Suivre vos demandes de partage</small></span>
                        <span class="ms-auto" aria-hidden="true">→</span>
                    </a>
                </div>
                <div class="col-lg-4">
                    <a class="ss-member-card" href="{{ route('equipment.index') }}">
                        <span class="ss-member-card-icon" aria-hidden="true">▦</span>
                        <span><strong>Explorer le catalogue</strong><small>Découvrir les équipements disponibles</small></span>
                        <span class="ms-auto" aria-hidden="true">→</span>
                    </a>
                </div>
            </div>
            <div class="ss-empty-panel mt-4">
                <span class="ss-empty-icon" aria-hidden="true">✳</span>
                <h2>Votre espace prend forme</h2>
                <p>Les annonces et réservations apparaîtront ici lorsque ces modules seront activés.</p>
                <a class="btn btn-primary ss-button" href="{{ route('equipment.index') }}">Parcourir les équipements</a>
            </div>
        </div>
    </section>
@endsection
