@extends('layouts.front')

@section('title', 'Mon profil — SolarShare')

@section('content')
    <section class="ss-page-heading">
        <div class="container">
            <span class="ss-section-kicker">Mon compte</span>
            <h1 class="ss-section-title">Mon profil</h1>
            <p class="ss-section-copy mb-0">Consultez et mettez à jour les informations associées à votre compte SolarShare.</p>
        </div>
    </section>
    <section class="ss-section pt-0">
        <div class="container">
            <div class="ss-profile-card">
                <div class="ss-profile-header">
                    <span class="ss-profile-avatar">{{ mb_substr($user->name, 0, 1) }}</span>
                    <div><h2>{{ $user->name }}</h2><p>{{ $user->email }}</p></div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}" class="mt-4">
                    @csrf
                    @method('PATCH')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="profile-name">Nom complet</label>
                            <input id="profile-name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" maxlength="255" required autocomplete="name">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="profile-email">Adresse e-mail</label>
                            <input id="profile-email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" maxlength="255" required autocomplete="email">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="profile-phone">Téléphone</label>
                            <input id="profile-phone" name="phone" type="tel" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}" maxlength="30" autocomplete="tel">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="profile-address">Adresse</label>
                            <input id="profile-address" name="address" class="form-control @error('address') is-invalid @enderror" value="{{ old('address', $user->address) }}" maxlength="255" autocomplete="street-address">
                            @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <button class="btn btn-primary ss-button mt-4" type="submit">Enregistrer le profil</button>
                </form>

                <hr class="my-4">

                <h2 class="h5">Changer le mot de passe</h2>
                <form method="POST" action="{{ route('profile.password') }}" class="mt-3">
                    @csrf
                    @method('PUT')
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="current-password">Mot de passe actuel</label>
                            <input id="current-password" name="current_password" type="password" class="form-control @error('current_password') is-invalid @enderror" required autocomplete="current-password">
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="new-password">Nouveau mot de passe</label>
                            <input id="new-password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password-confirmation">Confirmer le nouveau mot de passe</label>
                            <input id="password-confirmation" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password">
                        </div>
                    </div>
                    <button class="btn btn-outline-success ss-button mt-4" type="submit">Modifier le mot de passe</button>
                </form>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a class="btn btn-outline-success ss-button" href="{{ route('equipment.mine') }}">Mes équipements</a>
                    <a class="btn btn-outline-success ss-button" href="{{ route('equipment.create') }}">Ajouter un équipement</a>
                </div>
            </div>
        </div>
    </section>
@endsection
