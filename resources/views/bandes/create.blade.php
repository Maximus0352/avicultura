@extends('layouts.app')

@section('titre', 'Nouvelle bande - Avicultura')

@section('fil', 'Nouvelle bande')

@section('contenu')
<x-entete titre="Nouvelle bande d'élevage" />
<form class="card form" method="POST" action="{{ route('bandes.store') }}" novalidate>
    @csrf
    <x-erreurs />
    @include('bandes._form')
    <x-pied :retour="route('bandes.index')" libelle="Créer la bande" />
</form>
@endsection
