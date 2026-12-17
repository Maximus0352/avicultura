@extends('layouts.app')

@section('titre', 'Observation sanitaire - Avicultura')

@section('fil', 'Lecture')

@section('contenu')
<x-entete titre="Observation sanitaire">
    <a href="{{ route('observations.index') }}" class="btn">Retour à la liste</a>
</x-entete>
<div class="card read">
    <div class="meta">
        <div><span>Bande</span>{{ $observation->bande->code }}</div>
        <div><span>Date</span>{{ $observation->date_observation->format('d/m/Y') }}</div>
        <div><span>Rédigée par</span>{{ $observation->user->nom }}</div>
    </div>
    <div class="body">{{ $texte }}</div>
    <div class="pad" style="border-top:1px solid var(--border)">
        <div class="note"><x-icone nom="lock" /><span>Contenu déchiffré à la demande. Cette consultation est journalisée.</span></div>
    </div>
</div>
@endsection
