@extends('layouts.app')

@section('titre', 'Modifier la production - Avicultura')

@section('fil', 'Modification')

@section('contenu')
<x-entete titre="Modifier la production" />
<form class="card form" method="POST" action="{{ route('productions.update', $production) }}" novalidate>
    @csrf
    @method('PUT')
    <x-erreurs />
    @include('productions._form')
    <x-pied :retour="route('productions.index')" libelle="Enregistrer les modifications" />
</form>
@endsection
