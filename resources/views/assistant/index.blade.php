@extends('layouts.front')

@section('title', 'Assistant SolarShare')

@section('content')
    <section class="ss-page-heading">
        <div class="container">
            <span class="ss-section-kicker">Votre guide énergétique</span>
            <h1 class="ss-section-title">Assistant SolarShare</h1>
            <p class="ss-section-copy mb-0">Un espace pour vous aider à découvrir les solutions énergétiques adaptées à votre projet.</p>
        </div>
    </section>
    <section class="ss-section pt-0">
        <div class="container">
            <div class="ss-assistant-panel">
                <div class="ss-assistant-orb" aria-hidden="true"><span>✳</span></div>
                <span class="ss-demo-badge">En préparation</span>
                <h2>Un accompagnement bientôt disponible</h2>
                <p>L’assistant n’est pas encore connecté à un service d’intelligence artificielle. Cette interface sera activée dans une phase ultérieure.</p>
                <div class="ss-assistant-placeholder">
                    <span>Les réponses à vos questions sur l’énergie apparaîtront ici.</span>
                    <button class="btn btn-primary" type="button" disabled aria-disabled="true">Bientôt disponible</button>
                </div>
            </div>
        </div>
    </section>
@endsection
