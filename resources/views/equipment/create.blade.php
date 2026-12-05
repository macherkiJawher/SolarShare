@extends('layouts.front')

@section('title', 'Ajouter un équipement — SolarShare')

@section('content')
    <section class="ss-page-heading">
        <div class="container">
            <span class="ss-section-kicker">Partager une solution énergétique</span>
            <h1 class="ss-section-title">Ajouter un équipement</h1>
            <p class="ss-section-copy mb-0">Présentez votre équipement à la communauté SolarShare.</p>
        </div>
    </section>
    <section class="ss-section pt-0">
        <div class="container">
            @include('equipment._form', ['equipment' => null])
        </div>
    </section>
@endsection
