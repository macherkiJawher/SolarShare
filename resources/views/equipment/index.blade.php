@extends('layouts.front')

@section('title', 'Catalogue des équipements — SolarShare')

@section('content')
    <section class="ss-page-heading">
        <div class="container">
            <span class="ss-section-kicker">Le catalogue SolarShare</span>
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3">
                <div>
                    <h1 class="ss-section-title">Équipements à partager</h1>
                    <p class="ss-section-copy mb-0">Explorez les solutions énergétiques disponibles près de chez vous.</p>
                </div>
                @auth
                    <a class="btn btn-primary ss-button" href="{{ route('equipment.create') }}">Proposer un équipement</a>
                @endauth
            </div>
        </div>
    </section>

    <section class="ss-section pt-0">
        <div class="container">
            <form class="ss-catalog-toolbar ss-catalog-filters" method="GET" action="{{ route('equipment.index') }}">
                <div class="row g-3 w-100">
                    <div class="col-12">
                        <label class="form-label" for="equipment-search">Recherche</label>
                        <input id="equipment-search" class="form-control" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nom ou description">
                        @error('q')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6 col-lg-4">
                        <label class="form-label" for="equipment-category">Catégorie</label>
                        <select id="equipment-category" class="form-select" name="category">
                            <option value="">Toutes les catégories</option>
                            @foreach (\App\Models\Equipment::CATEGORIES as $category)
                                <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                        @error('category')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6 col-lg-4">
                        <label class="form-label" for="equipment-location">Localisation</label>
                        <input id="equipment-location" class="form-control" type="search" name="location" value="{{ $filters['location'] ?? '' }}" placeholder="Ville ou région">
                        @error('location')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6 col-lg-4">
                        <label class="form-label" for="equipment-sort">Trier par</label>
                        <select id="equipment-sort" class="form-select" name="sort">
                            <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Plus récents</option>
                            <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Plus anciens</option>
                            <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Prix croissant</option>
                            <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Prix décroissant</option>
                        </select>
                        @error('sort')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="equipment-min-price">Prix minimum (€/jour)</label>
                        <input id="equipment-min-price" class="form-control" type="number" name="min_price" min="0" step="0.01" value="{{ $filters['min_price'] ?? '' }}">
                        @error('min_price')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="equipment-max-price">Prix maximum (€/jour)</label>
                        <input id="equipment-max-price" class="form-control" type="number" name="max_price" min="0" step="0.01" value="{{ $filters['max_price'] ?? '' }}">
                        @error('max_price')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="equipment-min-power">Puissance min. (W)</label>
                        <input id="equipment-min-power" class="form-control" type="number" name="min_power_watt" min="1" step="1" value="{{ $filters['min_power_watt'] ?? '' }}">
                        @error('min_power_watt')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="equipment-max-power">Puissance max. (W)</label>
                        <input id="equipment-max-power" class="form-control" type="number" name="max_power_watt" min="1" step="1" value="{{ $filters['max_power_watt'] ?? '' }}">
                        @error('max_power_watt')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 d-flex flex-wrap align-items-center gap-2">
                        <button class="btn btn-primary ss-button" type="submit">Rechercher</button>
                        @if (count(array_filter($filters, fn ($value) => $value !== null && $value !== '')) > 0)
                            <a class="btn btn-outline-secondary" href="{{ route('equipment.index') }}">Effacer les filtres</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="d-flex justify-content-between align-items-center mt-4 mb-3">
                <p class="ss-results-caption mb-0"><strong>{{ $equipments->total() }}</strong> équipement(s) disponible(s)</p>
            </div>

            @if ($equipments->isEmpty())
                <div class="ss-empty-panel">
                    <span class="ss-empty-icon" aria-hidden="true">⌕</span>
                    <h2>Aucun équipement trouvé</h2>
                    <p>Essayez d’élargir votre recherche ou revenez consulter le catalogue plus tard.</p>
                    <a class="btn btn-outline-success ss-button" href="{{ route('equipment.index') }}">Voir tout le catalogue</a>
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
                                    <div class="d-flex justify-content-between align-items-start gap-3">
                                        <h2>{{ $equipment->name }}</h2>
                                        <span class="ss-equipment-power">{{ $equipment->power_watt ? number_format($equipment->power_watt, 0, ',', ' ').' W' : 'Puissance —' }}</span>
                                    </div>
                                    <p class="ss-equipment-location"><span aria-hidden="true">⌖</span> {{ $equipment->location }}</p>
                                    <div class="ss-equipment-card-footer">
                                        <p class="mb-0"><strong>{{ number_format((float) $equipment->daily_price, 2, ',', ' ') }} €</strong><span> / jour</span></p>
                                        <a class="btn btn-outline-success btn-sm" href="{{ route('equipment.show', $equipment) }}">Consulter <span aria-hidden="true">→</span></a>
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
