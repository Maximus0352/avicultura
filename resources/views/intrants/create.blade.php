@extends('layouts.app')

@section('titre', 'Nouvel intrant - Avicultura')

@section('fil', 'Nouvel intrant')

@section('contenu')
<x-entete titre="Nouvel intrant" />
<form class="card form" method="POST" action="{{ route('intrants.store') }}" novalidate>
    @csrf
    <x-erreurs />
    @include('intrants._form')
    <x-pied :retour="route('intrants.index')" libelle="Créer" />
</form>
@endsection
