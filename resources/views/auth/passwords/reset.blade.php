@extends('layouts.front')

@section('title', 'Choisir un nouveau mot de passe — SolarShare')

@section('content')
<section class="container ss-auth-section">
    <div class="card ss-auth-card ss-auth-card-otp">
        <div class="card-header ss-auth-header">Nouveau mot de passe</div>
        <div class="card-body ss-auth-body">
            <p class="text-secondary">Choisissez un nouveau mot de passe pour votre compte.</p>
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="password">Nouveau mot de passe</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" required autofocus>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password-confirm">Confirmer le mot de passe</label>
                    <input id="password-confirm" name="password_confirmation" type="password" autocomplete="new-password" class="form-control" required>
                </div>
                <button class="btn btn-primary ss-auth-submit" type="submit">Enregistrer le nouveau mot de passe</button>
            </form>
        </div>
    </div>
</section>
@endsection
