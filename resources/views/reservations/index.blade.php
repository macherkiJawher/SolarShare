@extends('layouts.front')

@section('title', 'Mes réservations — SolarShare')

@section('content')
    <section class="ss-page-heading">
        <div class="container">
            <span class="ss-section-kicker">Mon activité</span>
            <h1 class="ss-section-title">Mes réservations</h1>
            <p class="ss-section-copy mb-0">Suivez ici vos demandes de partage d’équipements.</p>
        </div>
    </section>
    <section class="ss-section pt-0">
        <div class="container">
            <div class="ss-empty-panel">
                <span class="ss-empty-icon" aria-hidden="true">▤</span>
                <h2>Aucune réservation pour le moment</h2>
                <p>Lorsque vous réserverez un équipement, les détails et le statut de votre demande apparaîtront ici.</p>
                <a class="btn btn-primary ss-button" href="{{ route('equipment.index') }}">Découvrir le catalogue</a>
            </div>
        </div>
    </section>
@endsection
