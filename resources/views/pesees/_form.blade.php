@php $edition = isset($pesee); @endphp

@if ($edition)
    <div class="field w">
        <label>Bande</label>
        <div><strong>{{ $pesee->bande->code }}</strong></div>
        @error('bande_id')
            <span class="err" role="alert">{{ $message }}</span>
        @enderror
    </div>
@else
    <x-champ nom="bande_id" label="Bande" type="select" vide="Choisir une bande en cours" data-choix-bande large
             :valeur="is_string(request('bande')) ? request('bande') : null"
             :options="$bandes->mapWithKeys(fn ($b) => [$b->id => $b->code . ' (' . number_format($b->vivant, 0, ',', ' ') . ' vivants)'])->all()" />
@endif
<x-champ nom="date_pesee" label="Date" type="date" :max="now()->toDateString()"
         :valeur="$edition ? $pesee->date_pesee->format('Y-m-d') : now()->toDateString()" large />
<x-champ nom="nombre_sujets" label="Nombre de sujets pesés" type="number" min="1" unite="sujets" :valeur="$pesee->nombre_sujets ?? null" />
<x-champ nom="poids_moyen" label="Poids moyen par sujet" type="number" step="0.001" min="0.001" max="20" unite="kg" :valeur="$pesee->poids_moyen ?? null" />
<x-champ nom="observation" label="Observation" type="textarea" rows="3" facultatif :valeur="$pesee->observation ?? null" />
