@extends('layouts.front')

@section('title', 'Réinitialiser le mot de passe — SolarShare')

@section('content')
<section class="container ss-auth-section">
    <div class="card ss-auth-card ss-auth-card-otp">
        <div class="card-header ss-auth-header">Mot de passe oublié ?</div>
        <div class="card-body ss-auth-body">
            <p class="text-secondary">Indiquez l’adresse e-mail de votre compte. Si elle est enregistrée, vous recevrez un code à 6 chiffres.</p>
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="email">Adresse e-mail</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" class="form-control @error('email') is-invalid @enderror" required autofocus>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-primary ss-auth-submit" type="submit">Envoyer un code</button>
            </form>
            <a class="ss-auth-secondary-link" href="{{ route('login') }}">Retour à la connexion</a>
        </div>
    </div>
</section>
@endsection
