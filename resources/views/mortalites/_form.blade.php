@php $edition = isset($mortalite); @endphp

@if ($edition)
    <p>Bande : <strong>{{ $mortalite->bande->code }}</strong></p>
    @error('bande_id')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror
@else
    <div class="mb-3">
        <label for="bande_id" class="form-label">Bande</label>
        <select id="bande_id" name="bande_id" class="form-select @error('bande_id') is-invalid @enderror">
            <option value="">Choisir une bande en cours</option>
            @foreach ($bandes as $bande)
                <option value="{{ $bande->id }}" @selected((string) old('bande_id', request('bande')) === (string) $bande->id)>
                    {{ $bande->code }} ({{ number_format($bande->vivant, 0, ',', ' ') }} vivants)
                </option>
            @endforeach
        </select>
        @error('bande_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
@endif

<x-champ nom="date_mortalite" label="Date" type="date" :max="now()->toDateString()"
         :valeur="$edition ? $mortalite->date_mortalite->format('Y-m-d') : now()->toDateString()" />
<x-champ nom="quantite" label="Quantité" type="number" min="1" :valeur="$mortalite->quantite ?? null" />
<div class="mb-3">
    <label for="motif" class="form-label">Motif</label>
    <select id="motif" name="motif" class="form-select @error('motif') is-invalid @enderror">
        @foreach (\App\Models\Mortalite::MOTIFS as $valeur => $libelle)
            <option value="{{ $valeur }}" @selected(old('motif', $mortalite->motif ?? 'maladie') === $valeur)>{{ $libelle }}</option>
        @endforeach
    </select>
    @error('motif')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
<div class="mb-3">
    <label for="observation" class="form-label">Observation (facultatif)</label>
    <textarea id="observation" name="observation" rows="3"
              class="form-control @error('observation') is-invalid @enderror">{{ old('observation', $mortalite->observation ?? '') }}</textarea>
    @error('observation')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>