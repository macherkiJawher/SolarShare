@extends('layouts.admin')

@section('title', 'Modération des avis — SolarShare')
@section('page-title', 'Avis')

@section('content')
    <div class="ss-admin-page-heading">
        <div>
            <span class="ss-section-kicker">Confiance et qualité</span>
            <h1>Modération des avis</h1>
            <p>Consultez et modérez les évaluations des équipements.</p>
        </div>
        <span class="ss-count-pill">{{ $reviews->total() }} avis</span>
    </div>

    <section class="ss-admin-panel ss-review-admin-panel">
        <form method="GET" action="{{ route('admin.reviews.index') }}" class="p-3 border-bottom">
            <div class="row g-2 align-items-end">
                <div class="col-lg-7">
                    <label class="form-label" for="review-search">Recherche</label>
                    <input class="form-control" id="review-search" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Équipement, auteur ou commentaire">
                </div>
                <div class="col-sm-8 col-lg-3">
                    <label class="form-label" for="review-status">Statut</label>
                    <select class="form-select" id="review-status" name="status">
                        <option value="">Tous les statuts</option>
                        @foreach (\App\Models\Review::STATUSES as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>
                                {{ match ($status) {
                                    \App\Models\Review::STATUS_PENDING => 'En attente',
                                    \App\Models\Review::STATUS_PUBLISHED => 'Publié',
                                    \App\Models\Review::STATUS_HIDDEN => 'Masqué',
                                } }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-4 col-lg-2 d-grid">
                    <button class="btn btn-primary ss-button" type="submit">Filtrer</button>
                </div>
            </div>
        </form>

        <div class="ss-table-wrap">
            <table class="table ss-admin-table">
                <thead>
                    <tr><th>Équipement</th><th>Reviewer</th><th>Note</th><th>Statut</th><th>Envoyé le</th><th><span class="visually-hidden">Actions</span></th></tr>
                </thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            <td>
                                <strong>{{ $review->equipment->name }}</strong>
                                @if ($review->comment)
                                    <br><small class="text-secondary">{{ \Illuminate\Support\Str::limit($review->comment, 90) }}</small>
                                @endif
                            </td>
                            <td>{{ $review->reviewer->name }}</td>
                            <td><span class="text-warning" aria-label="{{ $review->rating }} étoiles sur 5">{{ str_repeat('★', $review->rating) }}</span></td>
                            <td>
                                @php
                                    $statusMeta = match ($review->status) {
                                        \App\Models\Review::STATUS_PENDING => ['En attente', 'warning'],
                                        \App\Models\Review::STATUS_PUBLISHED => ['Publié', 'success'],
                                        \App\Models\Review::STATUS_HIDDEN => ['Masqué', 'secondary'],
                                    };
                                @endphp
                                <span class="badge text-bg-{{ $statusMeta[1] }}">{{ $statusMeta[0] }}</span>
                            </td>
                            <td>{{ $review->created_at->format('d/m/Y') }}</td>
                            <td><a class="btn btn-outline-primary btn-sm" href="{{ route('admin.reviews.show', $review) }}">Examiner</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="ss-table-empty">
                                    <span aria-hidden="true">★</span>
                                    <strong>Aucun avis à afficher</strong>
                                    <small>Modifiez les filtres ou revenez plus tard.</small>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($reviews->hasPages())
            <div class="p-3">{{ $reviews->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>
@endsection
