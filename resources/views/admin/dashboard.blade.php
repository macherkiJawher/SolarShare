@extends('layouts.admin')

@section('title', 'Vue d’ensemble — SolarShare')
@section('page-title', 'Vue d’ensemble')

@section('content')
    <div class="ss-admin-page-heading">
        <div>
            <span class="ss-section-kicker">Tableau de bord</span>
            <h1>Bonjour, {{ Auth::user()->name }}</h1>
            <p>Voici un aperçu de l’activité de SolarShare.</p>
        </div>
    </div>

    <div class="row g-3 ss-admin-stats">
        <div class="col-sm-6 col-xl-3">
            <article class="ss-stat-card">
                <div class="ss-stat-top"><span>Total équipements</span><span class="ss-stat-icon ss-stat-icon-green" aria-hidden="true">▦</span></div>
                <strong>{{ $stats['total'] }}</strong>
                <small>tous statuts confondus</small>
            </article>
        </div>
        <div class="col-sm-6 col-xl-3">
            <article class="ss-stat-card">
                <div class="ss-stat-top"><span>En attente</span><span class="ss-stat-icon ss-stat-icon-lilac" aria-hidden="true">◷</span></div>
                <strong>{{ $stats['pending'] }}</strong>
                <small>à modérer</small>
            </article>
        </div>
        <div class="col-sm-6 col-xl-3">
            <article class="ss-stat-card">
                <div class="ss-stat-top"><span>Disponibles</span><span class="ss-stat-icon ss-stat-icon-blue" aria-hidden="true">✓</span></div>
                <strong>{{ $stats['available'] }}</strong>
                <small>dans le catalogue</small>
            </article>
        </div>
        <div class="col-sm-6 col-xl-3">
            <article class="ss-stat-card">
                <div class="ss-stat-top"><span>Suspendus / rejetés</span><span class="ss-stat-icon ss-stat-icon-sand" aria-hidden="true">!</span></div>
                <strong>{{ $stats['suspended'] }} / {{ $stats['rejected'] }}</strong>
                <small>suspendus / rejets</small>
            </article>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-12">
            <section class="ss-admin-panel h-100">
                <div class="ss-admin-panel-heading">
                    <div><h2>Dernières soumissions</h2><p>Équipements en attente de modération</p></div>
                    <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.equipment.index', ['status' => \App\Models\Equipment::STATUS_PENDING]) }}">Voir les demandes</a>
                </div>
                <div class="ss-activity-list">
                    @forelse ($pendingEquipments as $equipment)
                        <div class="ss-activity-item">
                            <span class="ss-activity-dot ss-dot-green"></span>
                            <div>
                                <strong>{{ $equipment->name }}</strong>
                                <p>{{ $equipment->owner?->name }} · {{ $equipment->category }}</p>
                                <small>{{ $equipment->created_at->diffForHumans() }}</small>
                            </div>
                            <a class="btn btn-outline-primary btn-sm ms-auto" href="{{ route('admin.equipment.show', $equipment) }}">Examiner</a>
                        </div>
                    @empty
                        <div class="p-4 text-secondary">Aucune soumission en attente.</div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
