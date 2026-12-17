@extends('layouts.app')

@section('titre', 'Corriger une mortalité - Avicultura')

@php
    $champs = ['date_mortalite' => 'Date', 'quantite' => 'Quantité', 'motif' => 'Motif', 'observation' => 'Observation'];
    $format = function ($champ, $valeur) {
        if ($valeur === null || $valeur === '') {
            return '-';
        }
        if ($champ === 'date_mortalite') {
            return \Illuminate\Support\Carbon::parse($valeur)->format('d/m/Y');
        }
        if ($champ === 'motif') {
            return \App\Models\Mortalite::MOTIFS[$valeur] ?? $valeur;
        }

        return $valeur;
    };
@endphp

@section('fil', 'Correction')

@section('contenu')
<x-entete titre="Corriger une mortalité" />
<div class="quick">
    <form class="card form" method="POST" action="{{ route('mortalites.update', $mortalite) }}" novalidate>
        @csrf
            @method('PUT')
        <div class="fs">
            <div class="fields">
                @include('mortalites._form')
            </div>
        </div>
        <x-pied :retour="route('mortalites.index')" libelle="Enregistrer la correction" annuler="Retour" />
    </form>
    <div class="stack">
        <x-contexte-bande :bandes="[$mortalite->bande]" :choisie="$mortalite->bande_id" />
        <x-historique :historique="$historique" :champs="$champs" :format="$format" />
    </div>
</div>
@endsection
