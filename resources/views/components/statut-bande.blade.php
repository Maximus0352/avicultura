@props(['statut'])
@php
    [$ton, $libelle] = [
        'planifiee' => ['', 'Planifiée'],
        'en_cours' => ['ok', 'En cours'],
        'terminee' => ['', 'Terminée'],
        'annulee' => ['ko', 'Annulée'],
    ][$statut];
@endphp
<x-badge :ton="$ton">{{ $libelle }}</x-badge>
