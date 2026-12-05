@extends('layouts.front')

@section('title', 'Catalogue des équipements — SolarShare')

@section('content')
    @php
        $equipmentSamples = [
            ['slug' => 'kit-solaire-nomade', 'name' => 'Kit solaire nomade', 'category' => 'Solaire', 'power' => '200 W', 'location' => 'Lyon', 'price' => '18 €', 'style' => 'sun'],
            ['slug' => 'batterie-partagee', 'name' => 'Batterie de stockage', 'category' => 'Stockage', 'power' => '1 200 Wh', 'location' => 'Grenoble', 'price' => '12 €', 'style' => 'battery'],
            ['slug' => 'station-energie-mobile', 'name' => 'Station énergie mobile', 'category' => 'Énergie mobile', 'power' => '500 W', 'location' => 'Annecy', 'price' => '24 €', 'style' => 'station'],
        ];
    @endphp

    <section class="ss-page-heading">
        <div class="container">
            <span class="ss-section-kicker">Le catalogue SolarShare</span>
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3">
                <div>
                    <h1 class="ss-section-title">Équipements à partager</h1>
                    <p class="ss-section-copy mb-0">Explorez des solutions énergétiques proposées par la communauté.</p>
                </div>
                <span class="ss-demo-badge"><span aria-hidden="true">ⓘ</span> Aperçu — données de démonstration</span>
            </div>
        </div>
    </section>

    <section class="ss-section pt-0">
        <div class="container">
            <div class="ss-catalog-toolbar">
                <div class="ss-search-box">
                    <span aria-hidden="true">⌕</span>
                    <input type="search" class="form-control" placeholder="Rechercher un équipement" aria-label="Recherche (aperçu)" disabled>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <select class="form-select ss-filter-select" aria-label="Catégorie (aperçu)" disabled><option>Toutes les catégories</option></select>
                    <select class="form-select ss-filter-select" aria-label="Localisation (aperçu)" disabled><option>Toutes les villes</option></select>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-4 mb-3">
                <p class="ss-results-caption mb-0"><strong>{{ count($equipmentSamples) }}</strong> exemples d’équipements</p>
                <span class="small text-secondary">Les filtres seront activés avec le catalogue réel.</span>
            </div>
            <div class="row g-4">
                @foreach ($equipmentSamples as $item)
                    <div class="col-md-6 col-xl-4">
                        <article class="ss-equipment-card h-100">
                            <div class="ss-equipment-art ss-equipment-art-{{ $item['style'] }}">
                                <span class="ss-equipment-category">{{ $item['category'] }}</span>
                                <span class="ss-equipment-demo">Démo</span>
                                <span class="ss-equipment-illustration" aria-hidden="true">
                                    @if ($item['style'] === 'sun')
                                        <svg viewBox="0 0 120 90" fill="none"><circle cx="87" cy="24" r="13" fill="#F6C85F"/><path d="M17 43h75L81 76H8l9-33Z" fill="#155B49"/><path d="m22 48-7 24m25-24-4 24m28-24-2 24m27-24-5 24M17 57h67M13 68h67" stroke="#8FD5B4" stroke-width="2"/></svg>
                                    @elseif ($item['style'] === 'battery')
                                        <svg viewBox="0 0 120 90" fill="none"><rect x="28" y="24" width="62" height="48" rx="8" fill="#F4F7F1" stroke="#155B49" stroke-width="3"/><path d="M90 39h8v18h-8" fill="#155B49"/><path d="m62 31-15 20h12l-3 15 18-23H62l4-12Z" fill="#EABF54"/></svg>
                                    @else
                                        <svg viewBox="0 0 120 90" fill="none"><rect x="35" y="14" width="50" height="64" rx="10" fill="#F4F7F1" stroke="#155B49" stroke-width="3"/><rect x="46" y="25" width="28" height="6" rx="3" fill="#A4C7B2"/><circle cx="60" cy="56" r="11" fill="#D9F0E2"/><path d="m62 47-8 11h7l-2 8 8-12h-7l2-7Z" fill="#25875C"/></svg>
                                    @endif
                                </span>
                            </div>
                            <div class="ss-equipment-card-body">
                                <div class="d-flex justify-content-between align-items-start gap-3">
                                    <h2>{{ $item['name'] }}</h2>
                                    <span class="ss-equipment-power">{{ $item['power'] }}</span>
                                </div>
                                <p class="ss-equipment-location"><span aria-hidden="true">⌖</span> {{ $item['location'] }}</p>
                                <div class="ss-equipment-card-footer">
                                    <p class="mb-0"><strong>{{ $item['price'] }}</strong><span> / jour</span></p>
                                    <a class="btn btn-outline-success btn-sm" href="{{ route('equipment.show', ['slug' => $item['slug']]) }}">Consulter <span aria-hidden="true">→</span></a>
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
