@php $edition = isset($activite); @endphp

@if ($edition)
    <p>Bande : <strong>{{ $activite->bande->code }}</strong></p>
    @error('bande_id')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror
@else
    <div class="mb-3">
        <label for="bande_id" class="form-label">Bande</label>
        <select id="bande_id" name="bande_id" class="form-select @error('bande_id') is-invalid @enderror">
            <option value="">Choisir une bande en cours</option>
            @foreach ($bandes as $bande)
                <option value="{{ $bande->id }}" @selected((string) old('bande_id', request('bande')) === (string) $bande->id)>{{ $bande->code }}</option>
            @endforeach
        </select>
        @error('bande_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
@endif

<div class="mb-3">
    <label for="type" class="form-label">Type d'activité</label>
    <select id="type" name="type" class="form-select @error('type') is-invalid @enderror">
        @foreach (\App\Models\Activite::TYPES as $valeur => $libelle)
            <option value="{{ $valeur }}" @selected(old('type', $activite->type ?? 'nettoyage') === $valeur)>{{ $libelle }}</option>
        @endforeach
    </select>
    @error('type')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
<x-champ nom="date_activite" label="Date" type="date" :max="now()->toDateString()"
         :valeur="$edition ? $activite->date_activite->format('Y-m-d') : now()->toDateString()" />
<div class="mb-3">
    <label for="description" class="form-label">Description</label>
    <textarea id="description" name="description" rows="4"
              class="form-control @error('description') is-invalid @enderror">{{ old('description', $activite->description ?? '') }}</textarea>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>