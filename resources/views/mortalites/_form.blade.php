@php $edition = isset($mortalite); @endphp

@if ($edition)
    <div class="field w">
        <label>Bande</label>
        <div><strong>{{ $mortalite->bande->code }}</strong></div>
        @error('bande_id')
            <span class="err" role="alert">{{ $message }}</span>
        @enderror
    </div>
@else
    <x-champ nom="bande_id" label="Bande" type="select" vide="Choisir une bande en cours" data-choix-bande large
             :valeur="is_string(request('bande')) ? request('bande') : null"
             :options="$bandes->mapWithKeys(fn ($b) => [$b->id => $b->code . ' (' . number_format($b->vivant, 0, ',', ' ') . ' vivants)'])->all()" />
@endif
<x-champ nom="date_mortalite" label="Date" type="date" :max="now()->toDateString()"
         :valeur="$edition ? $mortalite->date_mortalite->format('Y-m-d') : now()->toDateString()" />
<x-champ nom="quantite" label="Quantité" type="number" min="1" unite="sujets" :valeur="$mortalite->quantite ?? null" />
<x-champ nom="motif" label="Motif" type="select" :options="\App\Models\Mortalite::MOTIFS" :valeur="$mortalite->motif ?? 'maladie'" large />
<x-champ nom="observation" label="Observation" type="textarea" rows="3" facultatif :valeur="$mortalite->observation ?? null" />
