@extends('layouts.app')

@section('titre', 'Nouvel utilisateur - Avicultura')

@section('fil', 'Nouveau compte')

@section('contenu')
<x-entete :titre="auth()->user()->estAdmin() ? 'Nouveau responsable' : 'Nouvel agent'" />
<form class="card form" method="POST" action="{{ route('utilisateurs.store') }}" novalidate>
    @csrf
    <x-erreurs />
    <x-section titre="Compte" aide="Identité et rattachement de l'utilisateur.">
        @if (auth()->user()->estAdmin())
            <x-champ nom="exploitation_id" label="Exploitation" type="select" vide="Choisir une exploitation" :options="$exploitations->pluck('nom', 'id')->all()" large />
        @endif
        @include('utilisateurs._form')
    </x-section>
    <x-pied :retour="route('utilisateurs.index')" libelle="Créer" />
</form>
@endsection
