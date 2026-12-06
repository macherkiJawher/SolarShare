@extends('layouts.front')

@section('title', 'Mes équipements — SolarShare')

@section('content')
    @php
        $statusLabels = [
            \App\Models\Equipment::STATUS_DRAFT => 'Brouillon',
            \App\Models\Equipment::STATUS_PENDING => 'En attente de validation',
            \App\Models\Equipment::STATUS_AVAILABLE => 'Publié',
            \App\Models\Equipment::STATUS_UNAVAILABLE => 'Indisponible',
            \App\Models\Equipment::STATUS_SUSPENDED => 'Suspendu',
        ];
    @endphp

    <section class="ss-page-heading">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
            <div>
                <span class="ss-section-kicker">Espace membre</span>
                <h1 class="ss-section-title">Mes équipements</h1>
                <p class="ss-section-copy mb-0">Gérez vos annonces et leur disponibilité.</p>
            </div>
            <a class="btn btn-primary ss-button" href="{{ route('equipment.create') }}">Ajouter un équipement</a>
        </div>
    </section>
    <section class="ss-section pt-0">
        <div class="container">
            @if ($equipments->isEmpty())
                <div class="ss-empty-panel">
                    <span class="ss-empty-icon" aria-hidden="true">▦</span>
                    <h2>Vous n’avez pas encore d’équipement</h2>
                    <p>Proposez votre premier équipement énergétique à la communauté.</p>
                    <a class="btn btn-primary ss-button" href="{{ route('equipment.create') }}">Ajouter un équipement</a>
                </div>
            @else
                <div class="row g-4">
                    @foreach ($equipments as $equipment)
                        <div class="col-md-6 col-xl-4">
                            <article class="ss-equipment-card h-100">
                                <div class="ss-equipment-art">
                                    <img class="ss-equipment-photo" src="{{ $equipment->image_url }}" data-fallback-src="{{ asset('images/equipment-placeholder.svg') }}" data-equipment-image alt="Photo de {{ $equipment->name }}" loading="lazy">
                                    <span class="ss-equipment-category">{{ $equipment->category }}</span>
                                </div>
                                <div class="ss-equipment-card-body">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <h2>{{ $equipment->name }}</h2>
                                        <span class="badge {{ $equipment->status === \App\Models\Equipment::STATUS_DRAFT && $equipment->moderation_note ? 'text-bg-warning' : 'text-bg-light' }}">{{ $equipment->status === \App\Models\Equipment::STATUS_DRAFT && $equipment->moderation_note ? 'À corriger' : ($statusLabels[$equipment->status] ?? $equipment->status) }}</span>
                                    </div>
                                    <p class="ss-equipment-location">{{ $equipment->location }} · {{ number_format((float) $equipment->daily_price, 2, ',', ' ') }} €/jour</p>
                                    @if ($equipment->moderation_note)
                                        <div class="alert {{ $equipment->status === \App\Models\Equipment::STATUS_SUSPENDED ? 'alert-danger' : 'alert-warning' }} py-2 px-3 small">
                                            <strong>{{ $equipment->status === \App\Models\Equipment::STATUS_SUSPENDED ? 'Motif de suspension' : ($equipment->status === \App\Models\Equipment::STATUS_DRAFT ? 'Motif de correction' : 'Motif de modération') }}</strong>
                                            <div>{{ $equipment->moderation_note }}</div>
                                        </div>
                                    @endif
                                    <div class="d-flex flex-wrap gap-2">
                                        <a class="btn btn-outline-success btn-sm" href="{{ route('equipment.show', $equipment) }}">Consulter</a>
                                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('equipment.edit', $equipment) }}">Modifier</a>
                                        @if ($equipment->status === \App\Models\Equipment::STATUS_DRAFT && $equipment->moderation_note)
                                            <form method="POST" action="{{ route('equipment.resubmit', $equipment) }}" onsubmit="return confirm('Soumettre à nouveau cet équipement pour validation ?');">
                                                @csrf
                                                @method('PATCH')
                                                <button class="btn btn-primary btn-sm" type="submit">Soumettre à nouveau</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('equipment.destroy', $equipment) }}" onsubmit="return confirm('Archiver cet équipement ? Il ne sera plus visible dans le catalogue.');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm" type="submit">Archiver</button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4">{{ $equipments->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </section>
@endsection
