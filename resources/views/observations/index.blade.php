@extends('layouts.app')

@section('titre', 'Observations sanitaires - Avicultura')

@section('contenu')
<x-entete titre="Observations sanitaires" sous-titre="Le contenu est chiffré. Il n'est déchiffré qu'à l'ouverture d'une observation.">
    @can('create', \App\Models\ObservationSanitaire::class)
        <a href="{{ route('observations.create') }}" class="btn pr"><x-icone nom="plus" :taille="16" />Enregistrer une observation</a>
    @endcan
</x-entete>

<div class="card">
    <x-filtres :action="route('observations.index')" :actifs="['bande']">
        <x-liste nom="bande" vide="Toutes les bandes" :options="$bandes->pluck('code', 'id')->all()" />
    </x-filtres>

    @if ($observations->isEmpty())
        <x-vide message="Aucune observation." icone="shield" :lien="route('observations.create')" libelle="Enregistrer une observation" />
    @else
        <div class="feed">
            @foreach ($observations as $observation)
                <div class="it">
                    <span class="g"><x-icone nom="lock" /></span>
                    <div>
                        <b>Observation du {{ $observation->date_observation->format('d/m/Y') }}</b>
                        <p>{{ $observation->bande->code }}, rédigée par {{ $observation->user->nom }}</p>
                    </div>
                    <div class="e">
                        <x-badge>Chiffré</x-badge>
                        @can('view', $observation)
                            <a href="{{ route('observations.show', $observation) }}" class="btn sm">Déchiffrer et lire</a>
                        @endcan
                    </div>
                </div>
            @endforeach
        </div>
    @endif
    {{ $observations->links() }}
</div>
@endsection
