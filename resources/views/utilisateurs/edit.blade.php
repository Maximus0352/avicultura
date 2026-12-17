@extends('layouts.app')

@section('titre', 'Modifier l\'utilisateur - Avicultura')

@section('fil', 'Modification')

@section('contenu')
<x-entete titre="Modifier l'utilisateur" :sous-titre="$utilisateur->libelleRole()" />
<form class="card form" method="POST" action="{{ route('utilisateurs.update', $utilisateur) }}" novalidate>
    @csrf
    @method('PUT')
    <x-erreurs />
    <x-section titre="Compte" aide="Identité de l'utilisateur.">
        @include('utilisateurs._form')
    </x-section>
    <x-pied :retour="route('utilisateurs.index')" libelle="Enregistrer les modifications" />
</form>
@endsection
