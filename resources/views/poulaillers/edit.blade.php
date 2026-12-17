@extends('layouts.app')

@section('titre', 'Modifier le poulailler - Avicultura')

@section('fil', 'Modification')

@section('contenu')
<x-entete titre="Modifier le poulailler" />
<form class="card form" method="POST" action="{{ route('poulaillers.update', $poulailler) }}" novalidate>
    @csrf
    @method('PUT')
    <x-erreurs />
    @include('poulaillers._form')
    <x-pied :retour="route('poulaillers.index')" libelle="Enregistrer les modifications" />
</form>
@endsection
