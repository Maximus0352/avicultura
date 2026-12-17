@extends('layouts.app')

@section('titre', 'Enregistrer une activité - Avicultura')

@section('fil', 'Nouvelle saisie')

@section('contenu')
<x-entete titre="Enregistrer une activité" />
<div class="quick">
    <form class="card form" method="POST" action="{{ route('activites.store') }}" novalidate>
        @csrf
        <div class="fs">
            <div class="fields">
                @include('activites._form')
            </div>
        </div>
        <x-pied :retour="route('activites.index')" libelle="Enregistrer" annuler="Annuler" />
    </form>
    <div class="stack">
        <x-contexte-bande :bandes="$bandes" :choisie="old('bande_id', is_string(request('bande')) ? request('bande') : null)" />
    </div>
</div>
@endsection
