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
                <div class="col-md-6 col-xl-3">
                    <a class="ss-member-card" href="{{ route('profile.edit') }}">
                        <span class="ss-member-card-icon" aria-hidden="true">♙</span>
                        <span><strong>Mon profil</strong><small>Consulter vos informations de compte</small></span>
                        <span class="ms-auto" aria-hidden="true">→</span>
                    </a>
                </div>
                <div class="col-md-6 col-xl-3">
                    <a class="ss-member-card" href="{{ route('reservations.index') }}">
                        <span class="ss-member-card-icon" aria-hidden="true">▤</span>
                        <span><strong>Mes réservations</strong><small>Suivre vos demandes de partage</small></span>
                        <span class="ms-auto" aria-hidden="true">→</span>
                    </a>
                </div>
                <div class="col-md-6 col-xl-3">
                    <a class="ss-member-card" href="{{ route('equipment.index') }}">
                        <span class="ss-member-card-icon" aria-hidden="true">▦</span>
                        <span><strong>Explorer le catalogue</strong><small>Découvrir les équipements disponibles</small></span>
                        <span class="ms-auto" aria-hidden="true">→</span>
                    </a>
                </div>
                <div class="col-md-6 col-xl-3">
                    <a class="ss-member-card" href="{{ route('equipment.mine') }}">
                        <span class="ss-member-card-icon" aria-hidden="true">▤</span>
                        <span><strong>Mes équipements</strong><small>Gérer vos annonces partagées</small></span>
                        <span class="ms-auto" aria-hidden="true">→</span>
                    </a>
                </div>
            </div>
            <div class="ss-empty-panel mt-4">
                <span class="ss-empty-icon" aria-hidden="true">✳</span>
                <h2>Partagez vos équipements</h2>
                <p>Ajoutez une annonce ou explorez les équipements disponibles proposés par la communauté.</p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a class="btn btn-primary ss-button" href="{{ route('equipment.create') }}">Ajouter un équipement</a>
                    <a class="btn btn-outline-success ss-button" href="{{ route('equipment.index') }}">Parcourir le catalogue</a>
                </div>
            </div>
        </div>
    </section>
@endsection
