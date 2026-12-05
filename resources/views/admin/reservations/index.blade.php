@extends('layouts.admin')

@section('title', 'Réservations — SolarShare')
@section('page-title', 'Réservations')

@section('content')
    <div class="ss-admin-page-heading">
        <div>
            <span class="ss-section-kicker">Suivi des échanges</span>
            <h1>Réservations</h1>
            <p>Consultez les demandes de partage et leur statut.</p>
        </div>
    </div>
    <section class="ss-admin-panel">
        <div class="ss-admin-panel-heading">
            <div><h2>Liste des réservations</h2><p>Les réservations seront disponibles après le développement du module dédié.</p></div>
            <span class="ss-count-pill">Aucune donnée</span>
        </div>
        <div class="ss-table-wrap">
            <table class="table ss-admin-table">
                <thead><tr><th>Référence</th><th>Équipement</th><th>Membre</th><th>Période</th><th>Statut</th></tr></thead>
                <tbody>
                    <tr><td colspan="5"><div class="ss-table-empty"><span aria-hidden="true">▤</span><strong>Aucune réservation à afficher</strong><small>Les demandes de réservation apparaîtront ici lorsqu’elles seront activées.</small></div></td></tr>
                </tbody>
            </table>
        </div>
    </section>
@endsection
