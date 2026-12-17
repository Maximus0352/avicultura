@extends('layouts.app')

@section('titre', 'Alimentation - Avicultura')

@section('contenu')
<x-entete titre="Alimentation" sous-titre="L'aliment distribué aux bandes, jour par jour.">
    @can('create', \App\Models\DistributionAliment::class)
        <a href="{{ route('distributions.create') }}" class="btn pr"><x-icone nom="plus" :taille="16" />Enregistrer une distribution</a>
    @endcan
</x-entete>

@if ($errors->any())
    <div class="note ko" style="margin-bottom:14px"><x-icone nom="warn" /><span>{{ $errors->first() }}</span></div>
@endif

<div class="card">
    <x-filtres :action="route('distributions.index')" :actifs="['bande', 'intrant', 'du', 'au']">
        <x-liste nom="bande" vide="Toutes les bandes" :options="$bandes->pluck('code', 'id')->all()" />
        <x-liste nom="intrant" vide="Tous les aliments" :options="$intrants->pluck('nom', 'id')->all()" />
        <x-periode />
    </x-filtres>

    @if ($distributions->isEmpty())
        <x-vide message="Aucune distribution trouvée." icone="wheat" :lien="route('distributions.create')" libelle="Enregistrer une distribution" />
    @else
        <table class="t rs">
            <thead>
                <tr><th><x-tri colonne="date_distribution" defaut="date_distribution">Date</x-tri></th><th>Bande</th><th>Aliment</th><th class="r"><x-tri colonne="quantite" defaut="date_distribution">Quantité</x-tri></th><th>Saisi par</th><th>Observation</th></tr>
            </thead>
            <tbody>
                @foreach ($distributions as $distribution)
                    <tr>
                    <td>{{ $distribution->date_distribution->format('d/m/Y') }}</td>
                    <td>{{ $distribution->bande->code }}</td>
                    <td>{{ $distribution->intrant->nom }}</td>
                    <td class="r">{{ \App\Models\Intrant::formater($distribution->quantite) }} {{ $distribution->intrant->unite }}</td>
                    <td>{{ $distribution->user->nom }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($distribution->observation, 50) ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
    {{ $distributions->links() }}
</div>
@endsection
