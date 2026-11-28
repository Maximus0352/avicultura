@php $edition = isset($pesee); @endphp

@if ($edition)
    <p>Bande : <strong>{{ $pesee->bande->code }}</strong></p>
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

<x-champ nom="date_pesee" label="Date" type="date" :max="now()->toDateString()"
         :valeur="$edition ? $pesee->date_pesee->format('Y-m-d') : now()->toDateString()" />
<x-champ nom="nombre_sujets" label="Nombre de sujets pesés" type="number" min="1" :valeur="$pesee->nombre_sujets ?? null" />
<x-champ nom="poids_moyen" label="Poids moyen (kg par sujet)" type="number" step="0.001" min="0.001" max="20" :valeur="$pesee->poids_moyen ?? null" />
<div class="mb-3">
    <label for="observation" class="form-label">Observation (facultatif)</label>
    <textarea id="observation" name="observation" rows="3"
              class="form-control @error('observation') is-invalid @enderror">{{ old('observation', $pesee->observation ?? '') }}</textarea>
    @error('observation')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>