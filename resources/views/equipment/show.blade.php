@extends('layouts.front')

@section('title', 'Détail d’un équipement — SolarShare')

@section('content')
    <section class="ss-page-heading">
        <div class="container">
            <a class="ss-back-link" href="{{ route('equipment.index') }}">← Retour au catalogue</a>
        </div>
    </section>
    <section class="ss-section pt-0">
        <div class="container">
            <div class="ss-detail-demo-banner"><span aria-hidden="true">ⓘ</span> Aperçu de démonstration — aucun équipement n’est encore enregistré.</div>
            <div class="row g-4 g-lg-5 align-items-start">
                <div class="col-lg-7">
                    <div class="ss-detail-art">
                        <span class="ss-equipment-category">Solaire</span>
                        <svg viewBox="0 0 360 260" role="img" aria-label="Illustration d’un kit solaire"><circle cx="270" cy="60" r="34" fill="#F6C85F"/><path d="M76 113h218l-30 104H46l30-104Z" fill="#155B49"/><path d="m99 124-23 81m67-81-13 81m67-81-4 81m58-81-9 81M69 151h217M59 179h218" stroke="#8FD5B4" stroke-width="5"/><path d="M167 219v19m-39 4h78" stroke="#155B49" stroke-width="7" stroke-linecap="round"/></svg>
                    </div>
                </div>
                <div class="col-lg-5">
                    <span class="ss-section-kicker">Équipement de démonstration · {{ $slug }}</span>
                    <h1 class="ss-detail-title">Kit solaire nomade</h1>
                    <p class="ss-section-copy">Une solution compacte pour produire une énergie d’appoint lors de vos projets en extérieur.</p>
                    <div class="ss-detail-price"><strong>18 €</strong><span> / jour</span></div>
                    <div class="ss-detail-facts">
                        <div><span>Puissance</span><strong>200 W</strong></div>
                        <div><span>Localisation</span><strong>Lyon</strong></div>
                        <div><span>Catégorie</span><strong>Panneau solaire</strong></div>
                    </div>
                    <div class="ss-empty-note mt-4">La réservation sera disponible lorsque le module d’équipements sera développé.</div>
                    <a class="btn btn-outline-success ss-button mt-3" href="{{ route('equipment.index') }}">Continuer l’exploration</a>
                </div>
            </div>
        </div>
    </section>
@endsection
