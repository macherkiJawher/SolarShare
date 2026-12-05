@extends('layouts.admin')

@section('title', 'Utilisateurs — SolarShare')
@section('page-title', 'Utilisateurs')

@section('content')
    <div class="ss-admin-page-heading">
        <div>
            <span class="ss-section-kicker">Gestion de la communauté</span>
            <h1>Utilisateurs</h1>
            <p>Consultez les membres inscrits sur SolarShare.</p>
        </div>
    </div>
    <section class="ss-admin-panel">
        <div class="ss-admin-panel-heading">
            <div><h2>Liste des utilisateurs</h2><p>Les données seront affichées lorsque le module sera connecté.</p></div>
            <span class="ss-count-pill">Aucune donnée</span>
        </div>
        <div class="ss-table-wrap">
            <table class="table ss-admin-table">
                <thead><tr><th>Utilisateur</th><th>Adresse e-mail</th><th>Rôle</th><th>Inscription</th><th>Statut</th></tr></thead>
                <tbody>
                    <tr><td colspan="5"><div class="ss-table-empty"><span aria-hidden="true">♙</span><strong>Aucun utilisateur à afficher</strong><small>La liste sera alimentée par les comptes enregistrés sur la plateforme.</small></div></td></tr>
                </tbody>
            </table>
        </div>
    </section>
@endsection
