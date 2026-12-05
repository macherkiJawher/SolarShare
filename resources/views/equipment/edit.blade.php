@extends('layouts.front')

@section('title', 'Modifier un équipement — SolarShare')

@section('content')
    <section class="ss-page-heading">
        <div class="container">
            <span class="ss-section-kicker">Mes équipements</span>
            <h1 class="ss-section-title">Modifier l’équipement</h1>
            <p class="ss-section-copy mb-0">Mettez à jour les informations de votre annonce.</p>
        </div>
    </section>
    <section class="ss-section pt-0">
        <div class="container">
            @include('equipment._form', ['equipment' => $equipment])
        </div>
    </section>
@endsection
