@php
    $editing = $equipment !== null;
    $previewSource = $editing ? $equipment->image_url : asset('images/equipment-placeholder.svg');
@endphp

<form class="ss-form-panel" method="POST" action="{{ $editing ? route('equipment.update', $equipment) : route('equipment.store') }}" enctype="multipart/form-data">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="row g-4">
        <div class="col-md-8">
            <label class="form-label" for="name">Nom de l’équipement <span class="text-danger">*</span></label>
            <input id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $equipment?->name) }}" maxlength="150" required>
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-4">
            <label class="form-label" for="category">Catégorie <span class="text-danger">*</span></label>
            <select id="category" name="category" class="form-select @error('category') is-invalid @enderror" required>
                <option value="">Choisir une catégorie</option>
                @foreach (\App\Models\Equipment::CATEGORIES as $category)
                    <option value="{{ $category }}" @selected(old('category', $equipment?->category) === $category)>{{ $category }}</option>
                @endforeach
            </select>
            @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <div class="ss-equipment-description-heading">
                <label class="form-label mb-0" for="description">Description <span class="text-danger">*</span></label>
                <button class="btn btn-outline-success btn-sm"
                    type="button"
                    data-description-generate
                    data-url="{{ route('assistant.equipment-description') }}"
                    data-csrf="{{ csrf_token() }}"
                    aria-controls="description">
                    Proposer une description avec SolarBot
                </button>
            </div>
            <textarea id="description" name="description" class="form-control @error('description') is-invalid @enderror" rows="5" maxlength="5000" required>{{ old('description', $equipment?->description) }}</textarea>
            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <p class="small text-secondary mt-2 mb-0" data-description-status role="status"></p>
        </div>
        <div class="col-12">
            <label class="form-label" for="description-characteristics">Caractéristiques complémentaires pour la suggestion <span class="text-secondary">(facultatif)</span></label>
            <textarea id="description-characteristics" class="form-control" rows="2" maxlength="3000" data-description-characteristics placeholder="Saisissez uniquement des caractéristiques que vous avez vérifiées."></textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="brand">Marque</label>
            <input id="brand" name="brand" class="form-control @error('brand') is-invalid @enderror" value="{{ old('brand', $equipment?->brand) }}" maxlength="100">
            @error('brand')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="power_watt">Puissance (W)</label>
            <input id="power_watt" name="power_watt" type="number" min="1" step="1" class="form-control @error('power_watt') is-invalid @enderror" value="{{ old('power_watt', $equipment?->power_watt) }}">
            @error('power_watt')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="daily_price">Prix par jour (€) <span class="text-danger">*</span></label>
            <input id="daily_price" name="daily_price" type="number" min="0.01" step="0.01" class="form-control @error('daily_price') is-invalid @enderror" value="{{ old('daily_price', $equipment?->daily_price) }}" required>
            @error('daily_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="location">Localisation <span class="text-danger">*</span></label>
            <input id="location" name="location" class="form-control @error('location') is-invalid @enderror" value="{{ old('location', $equipment?->location) }}" maxlength="255" required>
            @error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-lg-7">
            <label class="form-label" for="image">Photo de l’équipement</label>
            <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="form-control @error('image') is-invalid @enderror" data-equipment-image-input>
            <div class="form-text">JPG, PNG ou WEBP — 5 Mo maximum. Sans photo, l’illustration SolarShare sera utilisée.</div>
            @error('image')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-lg-5">
            <span class="form-label d-block">Aperçu</span>
            <img class="ss-form-image-preview" src="{{ $previewSource }}" data-default-src="{{ $previewSource }}" data-fallback-src="{{ asset('images/equipment-placeholder.svg') }}" data-equipment-image data-equipment-image-preview alt="Aperçu de l’image de l’équipement">
        </div>
        <div class="col-12">
            @if ($editing)
                <div class="ss-empty-note">Statut actuel : {{ $equipment->status }}. Le statut n’est pas modifiable depuis ce formulaire.</div>
            @else
                <div class="ss-empty-note">Après l’envoi, l’équipement sera placé en attente de validation avant sa publication.</div>
            @endif
        </div>
        <div class="col-12 d-flex flex-wrap gap-2">
            <button class="btn btn-primary ss-button" type="submit">{{ $editing ? 'Enregistrer les modifications' : 'Ajouter l’équipement' }}</button>
            <a class="btn btn-outline-secondary" href="{{ $editing ? route('equipment.mine') : route('equipment.index') }}">Annuler</a>
        </div>
    </div>
</form>
