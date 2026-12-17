@extends('layouts.app')

@section('titre', 'Enregistrer une distribution d\'aliment - Avicultura')

@section('fil', 'Nouvelle saisie')

@section('contenu')
<x-entete titre="Enregistrer une distribution d'aliment" />
<div class="quick">
    <form class="card form" method="POST" action="{{ route('distributions.store') }}" novalidate>
        @csrf
        <div class="fs">
            <div class="fields">
                <x-champ nom="bande_id" label="Bande" type="select" vide="Choisir une bande en cours" data-choix-bande large
                         :valeur="is_string(request('bande')) ? request('bande') : null" :options="$bandes->pluck('code', 'id')->all()" />
                <x-champ nom="intrant_id" label="Aliment" type="select" vide="Choisir un aliment" large
                         :options="$intrants->mapWithKeys(fn ($i) => [$i->id => $i->nom . ' (' . \App\Models\Intrant::formater($i->stock_actuel) . ' ' . $i->unite . ' en stock)'])->all()" />
                <x-champ nom="date_distribution" label="Date" type="date" :max="now()->toDateString()" :valeur="now()->toDateString()" />
                <x-champ nom="quantite" label="Quantité distribuée" type="number" step="0.001" min="0.001" />
                <x-champ nom="observation" label="Observation" type="textarea" rows="3" facultatif />
            </div>
        </div>
        <x-pied :retour="route('distributions.index')" libelle="Enregistrer" annuler="Annuler" />
    </form>
    <div class="stack">
        <x-contexte-bande :bandes="$bandes" :choisie="old('bande_id', is_string(request('bande')) ? request('bande') : null)" />
    </div>
</div>
@endsection
