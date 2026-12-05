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
        <span class="ss-demo-badge"><span aria-hidden="true">ⓘ</span> Chiffres de démonstration</span>
    </div>

    <div class="ss-admin-demo-note">Les indicateurs et l’activité ci-dessous sont illustratifs et ne proviennent pas de la base de données.</div>

    <div class="row g-3 ss-admin-stats">
        <div class="col-sm-6 col-xl-3">
            <article class="ss-stat-card">
                <div class="ss-stat-top"><span>Utilisateurs</span><span class="ss-stat-icon ss-stat-icon-green" aria-hidden="true">♙</span></div>
                <strong>248</strong>
                <small><span class="ss-stat-trend">↗ 12 %</span> sur le mois</small>
            </article>
        </div>
        <div class="col-sm-6 col-xl-3">
            <article class="ss-stat-card">
                <div class="ss-stat-top"><span>Équipements</span><span class="ss-stat-icon ss-stat-icon-blue" aria-hidden="true">▦</span></div>
                <strong>36</strong>
                <small>dans le catalogue</small>
            </article>
        </div>
        <div class="col-sm-6 col-xl-3">
            <article class="ss-stat-card">
                <div class="ss-stat-top"><span>Réservations</span><span class="ss-stat-icon ss-stat-icon-sand" aria-hidden="true">▤</span></div>
                <strong>52</strong>
                <small>toutes périodes confondues</small>
            </article>
        </div>
        <div class="col-sm-6 col-xl-3">
            <article class="ss-stat-card">
                <div class="ss-stat-top"><span>Annonces à valider</span><span class="ss-stat-icon ss-stat-icon-lilac" aria-hidden="true">◷</span></div>
                <strong>7</strong>
                <small>en attente de modération</small>
            </article>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-xl-8">
            <section class="ss-admin-panel h-100">
                <div class="ss-admin-panel-heading">
                    <div><h2>Activité de la plateforme</h2><p>Exemple de visualisation mensuelle</p></div>
                    <span class="ss-period-label">6 derniers mois</span>
                </div>
                <div class="ss-chart" role="img" aria-label="Graphique de démonstration : activité mensuelle en hausse de janvier à juin">
                    <div class="ss-chart-y-axis"><span>60</span><span>40</span><span>20</span><span>0</span></div>
                    <div class="ss-chart-plot">
                        <div class="ss-chart-grid"><i></i><i></i><i></i><i></i></div>
                        <div class="ss-chart-bars">
                            <div><span class="ss-chart-bar" style="--bar-height: 34%"></span><small>Jan</small></div>
                            <div><span class="ss-chart-bar" style="--bar-height: 48%"></span><small>Fév</small></div>
                            <div><span class="ss-chart-bar" style="--bar-height: 43%"></span><small>Mar</small></div>
                            <div><span class="ss-chart-bar" style="--bar-height: 67%"></span><small>Avr</small></div>
                            <div><span class="ss-chart-bar" style="--bar-height: 74%"></span><small>Mai</small></div>
                            <div><span class="ss-chart-bar ss-chart-bar-active" style="--bar-height: 92%"></span><small>Juin</small></div>
                        </div>
                    </div>
                </div>
                <div class="ss-chart-legend"><span></span> Activité (données illustratives)</div>
            </section>
        </div>
        <div class="col-xl-4">
            <section class="ss-admin-panel h-100">
                <div class="ss-admin-panel-heading">
                    <div><h2>Activité récente</h2><p>Exemples d’événements</p></div>
                    <span class="ss-activity-more" aria-hidden="true">•••</span>
                </div>
                <div class="ss-activity-list">
                    <div class="ss-activity-item"><span class="ss-activity-dot ss-dot-green"></span><div><strong>Nouvel utilisateur</strong><p>Inscription d’un membre</p><small>Aujourd’hui · Démo</small></div></div>
                    <div class="ss-activity-item"><span class="ss-activity-dot ss-dot-blue"></span><div><strong>Nouvel équipement</strong><p>Annonce ajoutée au catalogue</p><small>Hier · Démo</small></div></div>
                    <div class="ss-activity-item"><span class="ss-activity-dot ss-dot-sand"></span><div><strong>Réservation créée</strong><p>Demande de partage reçue</p><small>Cette semaine · Démo</small></div></div>
                </div>
            </section>
        </div>
    </div>
@endsection
