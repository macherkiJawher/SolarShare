@extends('layouts.admin')

@section('title', 'Équipements — SolarShare')
@section('page-title', 'Équipements')

@section('content')
    <div class="ss-admin-page-heading">
        <div>
            <span class="ss-section-kicker">Catalogue partagé</span>
            <h1>Équipements</h1>
            <p>Suivez les équipements proposés par la communauté.</p>
        </div>
    </div>
    <section class="ss-admin-panel">
        <div class="ss-admin-panel-heading">
            <div><h2>Gestion des équipements</h2><p>Recherchez, filtrez et modérez les annonces de la communauté.</p></div>
            <span class="ss-count-pill">{{ $equipments->total() }} équipement(s)</span>
        </div>
        <form method="GET" action="{{ route('admin.equipment.index') }}" class="p-3 border-bottom">
            <div class="row g-2 align-items-end">
                <div class="col-lg-5">
                    <label class="form-label" for="admin-equipment-search">Recherche</label>
                    <input id="admin-equipment-search" class="form-control" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nom ou propriétaire">
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="admin-equipment-status">Statut</label>
                    <select id="admin-equipment-status" class="form-select" name="status">
                        <option value="">Tous les statuts</option>
                        @foreach (\App\Models\Equipment::STATUSES as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>
                                {{ match ($status) {
                                    \App\Models\Equipment::STATUS_DRAFT => 'Brouillon',
                                    \App\Models\Equipment::STATUS_PENDING => 'En attente',
                                    \App\Models\Equipment::STATUS_AVAILABLE => 'Disponible',
                                    \App\Models\Equipment::STATUS_UNAVAILABLE => 'Indisponible',
                                    \App\Models\Equipment::STATUS_SUSPENDED => 'Suspendu',
                                } }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="admin-equipment-sort">Tri</label>
                    <select id="admin-equipment-sort" class="form-select" name="sort">
                        <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Plus récent</option>
                        <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Plus ancien</option>
                        <option value="name" @selected(($filters['sort'] ?? '') === 'name')>Nom</option>
                    </select>
                </div>
                <div class="col-lg-2 d-grid">
                    <button class="btn btn-primary ss-button" type="submit">Filtrer</button>
                </div>
            </div>
        </form>
        <div class="ss-table-wrap">
            <table class="table ss-admin-table">
                <thead><tr><th>Photo</th><th>Équipement</th><th>Catégorie</th><th>Propriétaire</th><th>Prix / jour</th><th>Statut</th></tr></thead>
                <tbody>
                    @forelse ($equipments as $equipment)
                        <tr>
                            <td><img class="ss-admin-equipment-thumbnail" src="{{ $equipment->image_url }}" data-fallback-src="{{ asset('images/equipment-placeholder.svg') }}" data-equipment-image alt="Photo de {{ $equipment->name }}" loading="lazy"></td>
                            <td><strong>{{ $equipment->name }}</strong><br><small class="text-secondary">{{ $equipment->location }} · {{ $equipment->created_at->format('d/m/Y') }}</small></td>
                            <td>{{ $equipment->category }}</td>
                            <td>{{ $equipment->owner?->name ?? '—' }}</td>
                            <td>{{ number_format((float) $equipment->daily_price, 2, ',', ' ') }} €</td>
                            <td>
                                @php
                                    $statusMeta = match ($equipment->status) {
                                        \App\Models\Equipment::STATUS_PENDING => ['En attente de validation', 'warning'],
                                        \App\Models\Equipment::STATUS_AVAILABLE => ['Publié', 'success'],
                                        \App\Models\Equipment::STATUS_SUSPENDED => ['Suspendu', 'danger'],
                                        \App\Models\Equipment::STATUS_DRAFT => [
                                            $equipment->moderation_note ? 'À corriger' : 'Brouillon — nouvelle soumission attendue',
                                            $equipment->moderation_note ? 'warning' : 'secondary',
                                        ],
                                        default => ['Indisponible', 'secondary'],
                                    };
                                @endphp
                                <span class="badge text-bg-{{ $statusMeta[1] }}">{{ $statusMeta[0] }}</span>
                                <div class="mt-2"><a class="btn btn-outline-primary btn-sm" href="{{ route('admin.equipment.show', $equipment) }}">Gérer le statut</a></div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="ss-table-empty"><span aria-hidden="true">▦</span><strong>Aucun équipement à afficher</strong><small>Ajustez les filtres ou créez une annonce depuis le site.</small></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($equipments->hasPages())
            <div class="p-3">{{ $equipments->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>
@endsection
