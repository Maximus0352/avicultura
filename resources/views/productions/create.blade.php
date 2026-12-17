@extends('layouts.app')

@section('titre', 'Nouvelle production - Avicultura')

@section('fil', 'Nouvelle production')

@section('contenu')
<x-entete titre="Nouvelle production" />
<form class="card form" method="POST" action="{{ route('productions.store') }}" novalidate>
    @csrf
    <x-erreurs />
    @include('productions._form')
    <x-pied :retour="route('productions.index')" libelle="Créer" />
</form>
@endsection
