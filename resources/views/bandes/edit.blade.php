@extends('layouts.app')

@section('titre', 'Modifier la bande - Avicultura')

@section('fil', 'Modification')

@section('contenu')
<x-entete :titre="'Modifier la bande ' . $bande->code">
    <x-slot:badges><x-statut-bande :statut="$bande->statut" /></x-slot:badges>
</x-entete>
<form class="card form" method="POST" action="{{ route('bandes.update', $bande) }}" novalidate>
    @csrf
    @method('PUT')
    <x-erreurs />
    @include('bandes._form')
    <x-pied :retour="route('bandes.show', $bande)" libelle="Enregistrer" />
</form>
@endsection
