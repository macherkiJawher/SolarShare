@extends('layouts.app')

@section('content')
<main class="container py-5">
    <div class="row align-items-center min-vh-50 py-5">
        <div class="col-lg-8">
            <p class="text-uppercase text-success fw-semibold mb-3">L’énergie renouvelable, ensemble</p>
            <h1 class="display-4 fw-bold">Partagez l’énergie.<br>Pas les dépenses.</h1>
            <p class="lead text-secondary mt-4">
                SolarShare met en relation les propriétaires et les personnes qui souhaitent louer
                des équipements énergétiques près de chez elles.
            </p>
            @guest
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a class="btn btn-success btn-lg" href="{{ route('register') }}">Rejoindre SolarShare</a>
                    <a class="btn btn-outline-secondary btn-lg" href="{{ route('login') }}">Se connecter</a>
                </div>
            @else
                <a class="btn btn-success btn-lg mt-4" href="{{ route('home') }}">Accéder à mon espace</a>
            @endguest
        </div>
    </div>
</main>
@endsection
