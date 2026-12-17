@extends('layouts.app')

@section('titre', 'Enregistrer une observation sanitaire - Avicultura')

@section('fil', 'Nouvelle saisie')

@section('contenu')
<x-entete titre="Enregistrer une observation sanitaire" />
<div class="quick">
    <form class="card form" method="POST" action="{{ route('observations.store') }}" novalidate>
        @csrf
        <div class="fs">
            <div class="fields">
                <div class="field w"><div class="note"><x-icone nom="lock" /><span>Le texte est chiffré (RSA-OAEP et AES-GCM) avant son enregistrement. Il ne sera pas conservé en cas d'erreur de saisie : conservez une copie avant d'envoyer.</span></div></div>
                <x-champ nom="bande_id" label="Bande" type="select" vide="Choisir une bande en cours" data-choix-bande
                         :valeur="is_string(request('bande')) ? request('bande') : null" :options="$bandes->pluck('code', 'id')->all()" />
                <x-champ nom="date_observation" label="Date" type="date" :max="now()->toDateString()" :valeur="now()->toDateString()" />
                <x-champ nom="contenu_observation" label="Observation" type="textarea" rows="7" maxlength="5000" :reprendre="false" />
            </div>
        </div>
        <x-pied :retour="route('observations.index')" libelle="Chiffrer et enregistrer" annuler="Annuler" />
    </form>
    <div class="stack">
        <x-contexte-bande :bandes="$bandes" :choisie="old('bande_id', is_string(request('bande')) ? request('bande') : null)" />
    </div>
</div>
@endsection
