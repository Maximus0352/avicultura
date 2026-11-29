@php
    $edition = isset($intrant);
    $verrouille = $verrouille ?? false;
@endphp

<x-champ nom="nom" label="Nom de l'intrant" :valeur="$intrant->nom ?? null" />

@if ($edition && $verrouille)
    <dl class="row">
        <dt class="col-sm-4">Catégorie</dt>
        <dd class="col-sm-8">{{ \App\Models\Intrant::CATEGORIES[$intrant->categorie] }}</dd>
        <dt class="col-sm-4">Unité</dt>
        <dd class="col-sm-8">{{ \App\Models\Intrant::UNITES[$intrant->unite] }}</dd>
    </dl>
    <p class="text-secondary">Des mouvements existent : la catégorie et l'unité ne sont plus modifiables.</p>
@else
    <div class="mb-3">
        <label for="categorie" class="form-label">Catégorie</label>
        <select id="categorie" name="categorie" class="form-select @error('categorie') is-invalid @enderror">
            @foreach (\App\Models\Intrant::CATEGORIES as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(old('categorie', $intrant->categorie ?? 'aliment') === $valeur)>{{ $libelle }}</option>
            @endforeach
        </select>
        @error('categorie')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="mb-3">
        <label for="unite" class="form-label">Unité</label>
        <select id="unite" name="unite" class="form-select @error('unite') is-invalid @enderror">
            @foreach (\App\Models\Intrant::UNITES as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(old('unite', $intrant->unite ?? 'kg') === $valeur)>{{ $libelle }}</option>
            @endforeach
        </select>
        @error('unite')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
@endif

<x-champ nom="seuil_critique" label="Seuil critique" type="number" step="0.001" min="0" :valeur="$intrant->seuil_critique ?? 0" />
<x-champ nom="prix_unitaire" label="Prix unitaire (Ar)" type="number" step="0.01" min="0" :valeur="$intrant->prix_unitaire ?? 0" />

@unless ($edition)
    <x-champ nom="stock_initial" label="Stock initial (facultatif)" type="number" step="0.001" min="0" />
@endunless