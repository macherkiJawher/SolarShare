@extends('layouts.front')

@section('title', 'Demander une réservation — SolarShare')

@section('content')
    <section class="ss-page-heading">
        <div class="container">
            <a class="ss-back-link" href="{{ route('equipment.show', $equipment) }}">← Retour à l’équipement</a>
            <span class="ss-section-kicker d-block mt-3">Demande de partage</span>
            <h1 class="ss-section-title">Réserver {{ $equipment->name }}</h1>
            <p class="ss-section-copy mb-0">Propriétaire : {{ $equipment->owner->name }}</p>
        </div>
    </section>
    <section class="ss-section pt-0">
        <div class="container">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row g-4 align-items-start">
                <div class="col-lg-5">
                    <div class="ss-detail-art">
                        <img class="ss-detail-photo" src="{{ $equipment->image_url }}" data-fallback-src="{{ asset('images/equipment-placeholder.svg') }}" data-equipment-image alt="Photo de {{ $equipment->name }}">
                    </div>
                    <div class="ss-form-panel mt-3">
                        <span class="d-block small text-secondary">Prix journalier</span>
                        <strong class="fs-4">{{ number_format((float) $equipment->daily_price, 2, ',', ' ') }} €</strong>
                        <p class="small text-secondary mb-0 mt-2">Le prix total est calculé à partir du tarif enregistré et de la durée demandée. La date de fin est exclusive.</p>
                    </div>
                </div>
                <div class="col-lg-7">
                    <form class="ss-form-panel" method="POST" action="{{ route('reservations.store', $equipment) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="start_date">Date de début <span class="text-danger">*</span></label>
                            <input class="form-control @error('start_date') is-invalid @enderror" id="start_date" name="start_date" type="date" min="{{ today()->toDateString() }}" value="{{ old('start_date') }}" required>
                            @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="end_date">Date de fin (non incluse) <span class="text-danger">*</span></label>
                            <input class="form-control @error('end_date') is-invalid @enderror" id="end_date" name="end_date" type="date" min="{{ today()->addDay()->toDateString() }}" value="{{ old('end_date') }}" required>
                            <div class="form-text">Une période du 12 au 13 correspond à une journée de location.</div>
                            @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="message">Message au propriétaire (facultatif)</label>
                            <textarea class="form-control @error('message') is-invalid @enderror" id="message" name="message" rows="4" maxlength="2000">{{ old('message') }}</textarea>
                            @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button class="btn btn-primary ss-button" type="submit">Envoyer la demande</button>
                        <a class="btn btn-outline-secondary" href="{{ route('equipment.show', $equipment) }}">Annuler</a>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
