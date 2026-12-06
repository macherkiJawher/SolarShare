@extends('layouts.admin')

@section('title', 'Avis — Modération SolarShare')
@section('page-title', 'Détail avis')

@section('content')
    <div class="ss-admin-page-heading">
        <div>
            <span class="ss-section-kicker">Modération de l’avis #{{ $review->getKey() }}</span>
            <h1>{{ $review->equipment->name }}</h1>
            <p>Examinez le contenu et choisissez une décision de modération.</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('admin.reviews.index') }}">← Retour à la liste</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="ss-admin-panel p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                    <div>
                        <h2 class="h5 mb-1">Avis de {{ $review->reviewer->name }}</h2>
                        <p class="small text-secondary mb-0">Réservation #{{ $review->reservation_id }} · {{ $review->created_at->format('d/m/Y à H:i') }}</p>
                    </div>
                    <div class="text-warning fs-5" aria-label="{{ $review->rating }} étoiles sur 5">
                        {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                    </div>
                </div>

                @if ($review->comment)
                    <blockquote class="border-start border-3 ps-3 mb-4 text-break">{{ $review->comment }}</blockquote>
                @else
                    <p class="text-secondary fst-italic">Aucun commentaire n’a été ajouté.</p>
                @endif

                @if ($review->moderation_note)
                    <div class="alert alert-secondary">
                        <strong>Note de modération</strong>
                        <p class="mb-0 mt-1 text-break">{{ $review->moderation_note }}</p>
                    </div>
                @endif
            </section>
        </div>

        <div class="col-lg-4">
            <section class="ss-admin-panel p-4">
                <h2 class="h5">Décision</h2>
                @php
                    $statusLabel = match ($review->status) {
                        \App\Models\Review::STATUS_PENDING => 'En attente',
                        \App\Models\Review::STATUS_PUBLISHED => 'Publié',
                        \App\Models\Review::STATUS_HIDDEN => 'Masqué',
                    };
                @endphp
                <p>Statut actuel : <strong>{{ $statusLabel }}</strong></p>

                @if ($review->status !== \App\Models\Review::STATUS_PUBLISHED)
                    <form method="POST" action="{{ route('admin.reviews.publish', $review) }}" class="mb-4">
                        @csrf
                        @method('PATCH')
                        <label class="form-label" for="publish-note">Note de modération <span class="text-secondary">(facultative)</span></label>
                        <textarea class="form-control @error('moderation_note') is-invalid @enderror" id="publish-note" name="moderation_note" rows="3" maxlength="1000">{{ old('moderation_note') }}</textarea>
                        @error('moderation_note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <button class="btn btn-success mt-3 w-100" type="submit">Publier l’avis</button>
                    </form>
                @endif

                @if (in_array($review->status, [\App\Models\Review::STATUS_PUBLISHED, \App\Models\Review::STATUS_HIDDEN], true))
                    <form method="POST" action="{{ route('admin.reviews.hide', $review) }}">
                        @csrf
                        @method('PATCH')
                        <label class="form-label" for="hide-note">Motif de masquage <span class="text-danger">(obligatoire)</span></label>
                        <textarea class="form-control @error('moderation_note') is-invalid @enderror" id="hide-note" name="moderation_note" rows="3" minlength="10" maxlength="1000" required>{{ old('moderation_note') }}</textarea>
                        @error('moderation_note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <button class="btn btn-outline-danger mt-3 w-100" type="submit">Masquer l’avis</button>
                    </form>
                @endif
            </section>
        </div>
    </div>
@endsection
