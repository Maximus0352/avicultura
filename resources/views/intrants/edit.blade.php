@extends('layouts.app')

@section('titre', 'Modifier l\'intrant - Avicultura')

@section('fil', 'Modification')

@section('contenu')
<x-entete titre="Modifier l'intrant" :sous-titre="'Stock actuel : ' . \App\Models\Intrant::formater($intrant->stock_actuel) . ' ' . $intrant->unite . '. Le stock ne se modifie que par des mouvements.'" />
<form class="card form" method="POST" action="{{ route('intrants.update', $intrant) }}" novalidate>
    @csrf
    @method('PUT')
    <x-erreurs />
    @include('intrants._form')
    <x-pied :retour="route('intrants.index')" libelle="Enregistrer" />
</form>
@endsection
