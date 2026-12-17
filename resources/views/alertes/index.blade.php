@extends('layouts.app')

@section('titre', 'Alertes de stock - Avicultura')

@php
    $etats = ['non_lue' => ['ko', 'Non lue', 'warn'], 'lue' => ['wa', 'Lue', 'bell'], 'resolue' => ['ok', 'Résolue', 'check']];
@endphp

@section('contenu')
<x-entete titre="Alertes de stock" sous-titre="Les intrants passés sous leur seuil critique." />

<x-onglets parametre="statut" :courant="$statut === 'toutes' ? '' : $statut" :onglets="[
    ['', 'Toutes', array_sum($compteurs)],
    ['actives', 'Actives', ($compteurs['non_lue'] ?? 0) + ($compteurs['lue'] ?? 0)],
    ['non_lue', 'Non lues', $compteurs['non_lue'] ?? 0],
    ['lue', 'Lues', $compteurs['lue'] ?? 0],
    ['resolue', 'Résolues', $compteurs['resolue'] ?? 0],
]" />

<div class="card">
    <x-filtres :action="route('alertes.index')" :actifs="['tri']" :conserves="['sens', 'statut']">
        <x-liste nom="tri" :options="['date_alerte' => 'Trier par date', 'statut' => 'Trier par statut']" />
    </x-filtres>

    @if ($alertes->isEmpty())
        <x-vide message="Aucune alerte trouvée." icone="bell" />
    @else
        <div class="feed">
            @foreach ($alertes as $alerte)
                <div class="it">
                    <span class="g {{ $etats[$alerte->statut][0] }}"><x-icone :nom="$etats[$alerte->statut][2]" /></span>
                    <div>
                        @if ($alerte->intrant)
                            <b><a href="{{ route('intrants.show', $alerte->intrant) }}">{{ $alerte->intrant->nom }}</a></b>
                        @endif
                        <span>{{ $alerte->message }}</span>
                        <p>{{ $alerte->date_alerte->format('d/m/Y H:i') }}@if ($alerte->date_resolution), résolue le {{ $alerte->date_resolution->format('d/m/Y H:i') }}@endif</p>
                    </div>
                    <div class="e">
                        <x-badge :ton="$etats[$alerte->statut][0]">{{ $etats[$alerte->statut][1] }}</x-badge>
                        @if ($alerte->statut === 'non_lue')
                            @can('marquerLue', $alerte)
                                <form method="POST" action="{{ route('alertes.lue', $alerte) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn sm">Marquer comme lue</button>
                                </form>
                            @endcan
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
    {{ $alertes->links() }}
</div>
@endsection
