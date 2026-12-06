@extends('layouts.admin')

@section('title', $equipment->name.' — Modération')
@section('page-title', 'Détail équipement')

@section('content')
    <div class="ss-admin-page-heading">
        <div>
            <span class="ss-section-kicker">Modération</span>
            <h1>{{ $equipment->name }}</h1>
            <p>Vérifiez les informations avant toute décision.</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('admin.equipment.index') }}">← Retour à la liste</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <section class="ss-admin-panel">
                <img class="ss-admin-equipment-photo" src="{{ $equipment->image_url }}" data-fallback-src="{{ asset('images/equipment-placeholder.svg') }}" data-equipment-image alt="Photo de {{ $equipment->name }}">
            </section>
        </div>
        <div class="col-lg-7">
            <section class="ss-admin-panel p-4 h-100">
                <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                    <h2 class="h4 mb-0">{{ $equipment->name }}</h2>
                    @php
                        $statusMeta = match ($equipment->status) {
                            \App\Models\Equipment::STATUS_PENDING => ['En attente de validation', 'warning'],
                            \App\Models\Equipment::STATUS_AVAILABLE => ['Publié', 'success'],
                            \App\Models\Equipment::STATUS_SUSPENDED => ['Suspendu', 'danger'],
                            \App\Models\Equipment::STATUS_DRAFT => [$equipment->moderation_note ? 'À corriger' : 'Brouillon — en attente de nouvelle soumission', 'warning'],
                            \App\Models\Equipment::STATUS_UNAVAILABLE => ['Indisponible', 'secondary'],
                            default => ['Indisponible', 'secondary'],
                        };
                    @endphp
                    <span class="badge text-bg-{{ $statusMeta[1] }}">{{ $statusMeta[0] }}</span>
                </div>

                <dl class="row">
                    <dt class="col-sm-4">Propriétaire</dt><dd class="col-sm-8">{{ $equipment->owner?->name }} · {{ $equipment->owner?->email }}</dd>
                    <dt class="col-sm-4">Catégorie</dt><dd class="col-sm-8">{{ $equipment->category }}</dd>
                    <dt class="col-sm-4">Marque</dt><dd class="col-sm-8">{{ $equipment->brand ?: 'Non renseignée' }}</dd>
                    <dt class="col-sm-4">Puissance</dt><dd class="col-sm-8">{{ $equipment->power_watt ? $equipment->power_watt.' W' : 'Non renseignée' }}</dd>
                    <dt class="col-sm-4">Prix journalier</dt><dd class="col-sm-8">{{ number_format((float) $equipment->daily_price, 2, ',', ' ') }} €</dd>
                    <dt class="col-sm-4">Localisation</dt><dd class="col-sm-8">{{ $equipment->location }}</dd>
                    <dt class="col-sm-4">Soumis le</dt><dd class="col-sm-8">{{ $equipment->created_at->format('d/m/Y à H:i') }}</dd>
                </dl>

                <h3 class="h6">Description</h3>
                <p>{{ $equipment->description }}</p>

                @if ($equipment->moderation_note)
                    <div class="alert alert-warning">
                        <strong>Motif de modération</strong>
                        <p class="mb-0 mt-1">{{ $equipment->moderation_note }}</p>
                    </div>
                @elseif ($equipment->status === \App\Models\Equipment::STATUS_DRAFT)
                    <div class="alert alert-secondary">Brouillon : en attente d’une nouvelle soumission par son propriétaire.</div>
                @endif

                <div class="d-flex flex-wrap gap-2 mt-4">
                    @if ($equipment->status === \App\Models\Equipment::STATUS_PENDING)
                        <form method="POST" action="{{ route('admin.equipment.approve', $equipment) }}" onsubmit="return confirm('Approuver cet équipement ?');">
                            @csrf @method('PATCH')
                            <button class="btn btn-success" type="submit">Approuver et publier</button>
                        </form>
                        <button class="btn btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#rejectEquipment">Retourner au propriétaire pour correction</button>
                        <div class="collapse w-100" id="rejectEquipment">
                            <form class="card card-body" method="POST" action="{{ route('admin.equipment.reject', $equipment) }}">
                                @csrf @method('PATCH')
                                <label class="form-label" for="reject_note">Motif de correction</label>
                                <textarea id="reject_note" class="form-control @error('moderation_note') is-invalid @enderror" name="moderation_note" rows="4" required>{{ old('moderation_note') }}</textarea>
                                @error('moderation_note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <button class="btn btn-danger mt-3" type="submit" onclick="return confirm('Retourner cet équipement au propriétaire pour correction ?');">Confirmer le retour pour correction</button>
                            </form>
                        </div>
                    @elseif ($equipment->status === \App\Models\Equipment::STATUS_AVAILABLE)
                        <button class="btn btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#suspendEquipment">Suspendre</button>
                        <div class="collapse w-100" id="suspendEquipment">
                            <form class="card card-body" method="POST" action="{{ route('admin.equipment.suspend', $equipment) }}">
                                @csrf @method('PATCH')
                                <label class="form-label" for="suspend_note">Motif de suspension</label>
                                <textarea id="suspend_note" class="form-control @error('moderation_note') is-invalid @enderror" name="moderation_note" rows="4" required>{{ old('moderation_note') }}</textarea>
                                @error('moderation_note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <button class="btn btn-danger mt-3" type="submit" onclick="return confirm('Suspendre cet équipement ?');">Confirmer la suspension</button>
                            </form>
                        </div>
                        <button class="btn btn-outline-warning" type="button" data-bs-toggle="collapse" data-bs-target="#unavailableEquipment">Rendre indisponible</button>
                        <div class="collapse w-100" id="unavailableEquipment">
                            <form class="card card-body" method="POST" action="{{ route('admin.equipment.unavailable', $equipment) }}">
                                @csrf @method('PATCH')
                                <label class="form-label" for="unavailable_note">Motif d’indisponibilité</label>
                                <textarea id="unavailable_note" class="form-control @error('moderation_note') is-invalid @enderror" name="moderation_note" rows="4" minlength="10" maxlength="2000" required>{{ old('moderation_note') }}</textarea>
                                @error('moderation_note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <button class="btn btn-warning mt-3" type="submit" onclick="return confirm('Rendre cet équipement indisponible ?');">Confirmer</button>
                            </form>
                        </div>
                    @elseif (in_array($equipment->status, [\App\Models\Equipment::STATUS_SUSPENDED, \App\Models\Equipment::STATUS_UNAVAILABLE], true))
                        <form method="POST" action="{{ route('admin.equipment.reactivate', $equipment) }}" onsubmit="return confirm('Réactiver cet équipement ?');">
                            @csrf @method('PATCH')
                            <button class="btn btn-success" type="submit">Réactiver</button>
                        </form>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
