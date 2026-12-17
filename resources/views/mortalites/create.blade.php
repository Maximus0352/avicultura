@extends('layouts.app')

@section('titre', 'Enregistrer une mortalité - Avicultura')

@section('fil', 'Nouvelle saisie')

@section('contenu')
<x-entete titre="Enregistrer une mortalité" />
<div class="quick">
    <form class="card form" method="POST" action="{{ route('mortalites.store') }}" novalidate>
        @csrf
        <div class="fs">
            <div class="fields">
                @include('mortalites._form')
            </div>
        </div>
        <x-pied :retour="route('mortalites.index')" libelle="Enregistrer" annuler="Annuler" />
    </form>
    <div class="stack">
        <x-contexte-bande :bandes="$bandes" :choisie="old('bande_id', is_string(request('bande')) ? request('bande') : null)" />
    </div>
</div>
@endsection
