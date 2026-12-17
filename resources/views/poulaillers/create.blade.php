@extends('layouts.app')

@section('titre', 'Nouveau poulailler - Avicultura')

@section('fil', 'Nouveau poulailler')

@section('contenu')
<x-entete titre="Nouveau poulailler" />
<form class="card form" method="POST" action="{{ route('poulaillers.store') }}" novalidate>
    @csrf
    <x-erreurs />
    @include('poulaillers._form')
    <x-pied :retour="route('poulaillers.index')" libelle="Créer" />
</form>
@endsection
