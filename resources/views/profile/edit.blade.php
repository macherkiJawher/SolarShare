@extends('layouts.front')

@section('title', 'Mon profil — SolarShare')

@section('content')
    <section class="ss-page-heading">
        <div class="container">
            <span class="ss-section-kicker">Mon compte</span>
            <h1 class="ss-section-title">Mon profil</h1>
            <p class="ss-section-copy mb-0">Consultez les informations associées à votre compte SolarShare.</p>
        </div>
    </section>
    <section class="ss-section pt-0">
        <div class="container">
            <div class="ss-profile-card">
                <div class="ss-profile-header">
                    <span class="ss-profile-avatar">{{ mb_substr(Auth::user()->name, 0, 1) }}</span>
                    <div><h2>{{ Auth::user()->name }}</h2><p>{{ Auth::user()->email }}</p></div>
                    <span class="ss-demo-badge ms-auto">Lecture seule</span>
                </div>
                <div class="row g-4 mt-2">
                    <div class="col-md-6"><label class="form-label" for="profile-name">Nom</label><input id="profile-name" class="form-control" value="{{ Auth::user()->name }}" readonly></div>
                    <div class="col-md-6"><label class="form-label" for="profile-email">Adresse e-mail</label><input id="profile-email" class="form-control" value="{{ Auth::user()->email }}" readonly></div>
                </div>
                <div class="ss-empty-note mt-4">La modification des informations de profil sera activée dans une prochaine étape.</div>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a class="btn btn-primary ss-button" href="{{ route('equipment.mine') }}">Mes équipements</a>
                    <a class="btn btn-outline-success ss-button" href="{{ route('equipment.create') }}">Ajouter un équipement</a>
                </div>
            </div>
        </div>
    </section>
@endsection
