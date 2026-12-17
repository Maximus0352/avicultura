@extends('layouts.app')

@section('titre', 'Poulaillers - Avicultura')

@php
    $pourcentage = $capaciteTotale > 0 ? min(100, (int) round($capaciteInstallee / $capaciteTotale * 100)) : 0;
    $etats = ['actif' => ['ok', 'Actif'], 'inactif' => ['', 'Inactif'], 'maintenance' => ['wa', 'En maintenance']];
@endphp

@section('contenu')
<x-entete titre="Poulaillers" sous-titre="Les bâtiments de votre exploitation et leur capacité.">
    <a href="{{ route('poulaillers.create') }}" class="btn pr"><x-icone nom="plus" :taille="16" />Nouveau poulailler</a>
</x-entete>

<div class="stack">
    <div class="card pad" style="display:grid;gap:8px">
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <span class="muted">Capacité installée</span>
            <b class="num">{{ number_format($capaciteInstallee, 0, ',', ' ') }} / {{ number_format($capaciteTotale, 0, ',', ' ') }} sujets</b>
        </div>
        <div class="meter" role="progressbar" aria-valuenow="{{ $pourcentage }}" aria-valuemin="0" aria-valuemax="100"><i style="width: {{ $pourcentage }}%"></i></div>
    </div>

    <div class="card">
        <x-filtres :action="route('poulaillers.index')" :actifs="['q', 'etat']" :conserves="['sens']">
            <x-recherche invite="Code ou nom" />
            <x-liste nom="etat" vide="Tous les états" :options="['actif' => 'Actif', 'maintenance' => 'En maintenance', 'inactif' => 'Inactif']" />
            <x-liste nom="tri" :options="['code' => 'Trier par code', 'nom' => 'Trier par nom', 'capacite' => 'Trier par capacité', 'etat' => 'Trier par état']" />
        </x-filtres>

        @if ($poulaillers->isEmpty())
            <x-vide message="Aucun poulailler trouvé." icone="coop" :lien="route('poulaillers.create')" libelle="Nouveau poulailler" />
        @else
            <div class="coops">
                @foreach ($poulaillers as $poulailler)
                    <div class="coop">
                        <div class="h">
                            <div><b>{{ $poulailler->nom }}</b><small>{{ $poulailler->code }}@if ($poulailler->localisation), {{ $poulailler->localisation }}@endif</small></div>
                            <x-badge :ton="$etats[$poulailler->etat][0]">{{ $etats[$poulailler->etat][1] }}</x-badge>
                        </div>
                        <div class="f">
                            <div><span>Capacité (sujets)</span><strong>{{ number_format($poulailler->capacite, 0, ',', ' ') }}</strong></div>
                            <a href="{{ route('poulaillers.edit', $poulailler) }}" class="btn sm">Modifier</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
        {{ $poulaillers->links() }}
    </div>
</div>
@endsection
