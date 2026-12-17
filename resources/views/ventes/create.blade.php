@extends('layouts.app')

@section('titre', 'Enregistrer une vente - Avicultura')

@section('fil', 'Nouvelle vente')

@section('contenu')
<x-entete titre="Enregistrer une vente" />
<form class="card form" method="POST" action="{{ route('ventes.store') }}" novalidate>
    @csrf
    <x-erreurs />
    <x-section titre="Vente" aide="Les sujets sortis et le montant encaissé.">
        <x-champ nom="bande_id" label="Bande" type="select" vide="Choisir une bande en cours" large
                 :valeur="is_string(request('bande')) ? request('bande') : null"
                 :options="$bandes->mapWithKeys(fn ($b) => [$b->id => $b->code . ' (' . number_format($b->vivant, 0, ',', ' ') . ' vivants)'])->all()" />
        <x-champ nom="date_vente" label="Date de vente" type="date" :max="now()->toDateString()" :valeur="now()->toDateString()" large />
        <x-champ nom="nombre_sujets" label="Nombre de sujets vendus" type="number" min="1" unite="sujets" />
        <x-champ nom="montant_total" label="Montant total" type="number" step="0.01" min="0.01" unite="Ar" />
        <div class="field w"><div class="note"><x-icone nom="info" /><span>Une recette est créée automatiquement dans les finances.</span></div></div>
    </x-section>
    <x-pied :retour="route('ventes.index')" libelle="Enregistrer" />
</form>
@endsection
