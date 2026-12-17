@extends('layouts.app')

@section('titre', 'Modifier l\'activité - Avicultura')

@section('fil', 'Modification')

@section('contenu')
<x-entete titre="Modifier l'activité" />
<div class="quick">
    <form class="card form" method="POST" action="{{ route('activites.update', $activite) }}" novalidate>
        @csrf
            @method('PUT')
        <div class="fs">
            <div class="fields">
                @include('activites._form')
            </div>
        </div>
        <x-pied :retour="route('activites.index')" libelle="Enregistrer" annuler="Annuler" />
    </form>
    <div class="stack">
        <x-contexte-bande :bandes="[$activite->bande]" :choisie="$activite->bande_id" />
    </div>
</div>
@endsection
