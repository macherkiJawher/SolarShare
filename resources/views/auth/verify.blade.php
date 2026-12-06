@extends('layouts.front')

@section('title', 'Vérification de votre adresse e-mail — SolarShare')

@section('content')
<section class="container ss-auth-section">
    <div class="card ss-auth-card ss-auth-card-otp">
        <div class="card-header ss-auth-header">Vérification de votre adresse e-mail</div>
        <div class="card-body ss-auth-body">
            <p class="text-secondary">Saisissez le code à 6 chiffres envoyé à <strong>{{ auth()->user()->email }}</strong>.</p>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('verification.code.verify') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="code">Code de vérification</label>
                    <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" class="form-control @error('code') is-invalid @enderror" required autofocus aria-describedby="code-help">
                    <div class="form-text" id="code-help">Le code expire après {{ (int) config('services.otp.expires_minutes', 10) }} minutes.</div>
                    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-primary ss-auth-submit" type="submit">Vérifier le code</button>
            </form>

            <form class="mt-3" method="POST" action="{{ route('verification.resend') }}">
                @csrf
                <p class="small text-center text-secondary mb-2" data-otp-countdown data-until="{{ $resendAt }}"></p>
                <button class="btn btn-outline-success w-100" type="submit" data-otp-resend>Renvoyer le code</button>
            </form>
        </div>
    </div>
</section>
@endsection
