@php $edition = isset($activite); @endphp

@if ($edition)
    <div class="field w">
        <label>Bande</label>
        <div><strong>{{ $activite->bande->code }}</strong></div>
        @error('bande_id')
            <span class="err" role="alert">{{ $message }}</span>
        @enderror
    </div>
@else
    <x-champ nom="bande_id" label="Bande" type="select" vide="Choisir une bande en cours" data-choix-bande large
             :valeur="is_string(request('bande')) ? request('bande') : null"
             :options="$bandes->pluck('code', 'id')->all()" />
@endif
<x-champ nom="type" label="Type d'activité" type="select" :options="\App\Models\Activite::TYPES" :valeur="$activite->type ?? 'nettoyage'" />
<x-champ nom="date_activite" label="Date" type="date" :max="now()->toDateString()"
         :valeur="$edition ? $activite->date_activite->format('Y-m-d') : now()->toDateString()" />
<x-champ nom="description" label="Description" type="textarea" rows="4" :valeur="$activite->description ?? null" />
