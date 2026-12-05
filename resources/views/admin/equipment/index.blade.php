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
            <div><h2>Catalogue des équipements</h2><p>La gestion des annonces sera activée avec le module métier.</p></div>
            <span class="ss-count-pill">Aucune donnée</span>
        </div>
        <div class="ss-table-wrap">
            <table class="table ss-admin-table">
                <thead><tr><th>Équipement</th><th>Catégorie</th><th>Propriétaire</th><th>Prix / jour</th><th>Statut</th></tr></thead>
                <tbody>
                    <tr><td colspan="5"><div class="ss-table-empty"><span aria-hidden="true">▦</span><strong>Aucun équipement à afficher</strong><small>Les annonces seront visibles ici après la mise en place du catalogue.</small></div></td></tr>
                </tbody>
            </table>
        </div>
    </section>
@endsection
