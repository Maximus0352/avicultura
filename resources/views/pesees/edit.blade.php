@extends('layouts.app')

@section('titre', 'Corriger une pesée - Avicultura')

@php
    $champs = [
        'date_pesee' => 'Date',
        'nombre_sujets' => 'Nombre de sujets',
        'poids_moyen' => 'Poids moyen',
        'observation' => 'Observation',
    ];
    $format = function ($champ, $valeur) {
        if ($valeur === null || $valeur === '') {
            return '-';
        }
        if ($champ === 'date_pesee') {
            return \Illuminate\Support\Carbon::parse($valeur)->format('d/m/Y');
        }
        if ($champ === 'poids_moyen') {
            return number_format((float) $valeur, 3, ',', ' ') . ' kg';
        }

        return $valeur;
    };
@endphp

@section('fil', 'Correction')

@section('contenu')
<x-entete titre="Corriger une pesée" />
<div class="quick">
    <form class="card form" method="POST" action="{{ route('pesees.update', $pesee) }}" novalidate>
        @csrf
            @method('PUT')
        <div class="fs">
            <div class="fields">
                @include('pesees._form')
            </div>
        </div>
        <x-pied :retour="route('pesees.index')" libelle="Enregistrer la correction" annuler="Retour" />
    </form>
    <div class="stack">
        <x-contexte-bande :bandes="[$pesee->bande]" :choisie="$pesee->bande_id" />
        <x-historique :historique="$historique" :champs="$champs" :format="$format" />
    </div>
</div>
@endsection
