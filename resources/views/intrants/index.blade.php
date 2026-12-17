@extends('layouts.app')

@section('titre', 'Intrants et stocks - Avicultura')

@php
    $onglet = request('critique') === '1' ? 'critiques' : match (request('actif')) { '1' => 'actifs', '0' => 'inactifs', default => 'tous' };
    $onglets = [
        'tous' => ['Tous', []],
        'actifs' => ['Actifs', ['actif' => '1']],
        'critiques' => ['Critiques', ['critique' => '1']],
        'inactifs' => ['Inactifs', ['actif' => '0']],
    ];
@endphp

@section('contenu')
<x-entete titre="Intrants et stocks" sous-titre="Aliments, médicaments, vaccins et matériel disponibles.">
    @can('create', \App\Models\Intrant::class)
        <a href="{{ route('intrants.create') }}" class="btn pr"><x-icone nom="plus" :taille="16" />Nouvel intrant</a>
    @endcan
</x-entete>

<div class="tabs">
    @foreach ($onglets as $cle => [$libelle, $parametres])
        <a class="{{ $onglet === $cle ? 'on' : '' }}"
           href="{{ request()->fullUrlWithQuery(array_merge(['actif' => null, 'critique' => null, 'page' => null], $parametres)) }}">{{ $libelle }}<em>{{ $compteurs[$cle] }}</em></a>
    @endforeach
</div>

<div class="card">
    <x-filtres :action="route('intrants.index')" :actifs="['q', 'categorie', 'actif', 'critique']" :conserves="['tri', 'sens', 'actif', 'critique']">
        <x-recherche invite="Rechercher par nom" />
        <x-liste nom="categorie" vide="Toutes les catégories" :options="\App\Models\Intrant::CATEGORIES" />
    </x-filtres>

    @if ($intrants->isEmpty())
        @can('create', \App\Models\Intrant::class)
            <x-vide message="Aucun intrant trouvé." icone="box" :lien="route('intrants.create')" libelle="Nouvel intrant" />
        @else
            <x-vide message="Aucun intrant trouvé." icone="box" />
        @endcan
    @else
        <table class="t rs">
            <thead>
                <tr>
                    <th><x-tri colonne="nom" defaut="nom" sens="asc">Nom</x-tri></th>
                    <th><x-tri colonne="categorie" defaut="nom" sens="asc">Catégorie</x-tri></th>
                    <th class="r"><x-tri colonne="stock_actuel" defaut="nom" sens="asc">Stock</x-tri></th>
                    <th class="r"><x-tri colonne="seuil_critique" defaut="nom" sens="asc">Seuil</x-tri></th>
                    <th class="r"><x-tri colonne="prix_unitaire" defaut="nom" sens="asc">Prix unitaire</x-tri></th>
                    <th>Statut</th>
                    <th><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($intrants as $intrant)
                    <tr>
                        <td>{{ $intrant->nom }}</td>
                        <td>{{ \App\Models\Intrant::CATEGORIES[$intrant->categorie] }}</td>
                        <td class="r">
                            <span>
                                {{ \App\Models\Intrant::formater($intrant->stock_actuel) }} {{ $intrant->unite }}
                                @if ($intrant->estCritique())
                                    <x-badge ton="ko">Critique</x-badge>
                                @endif
                            </span>
                        </td>
                        <td class="r">{{ \App\Models\Intrant::formater($intrant->seuil_critique) }} {{ $intrant->unite }}</td>
                        <td class="r">{{ \App\Models\Intrant::formater($intrant->prix_unitaire, 2) }} Ar</td>
                        <td><x-badge :ton="$intrant->actif ? 'ok' : ''">{{ $intrant->actif ? 'Actif' : 'Inactif' }}</x-badge></td>
                        <td class="act">
                            <div class="acts-ligne">
                                <a href="{{ route('intrants.show', $intrant) }}" class="btn sm">Voir</a>
                                @can('update', $intrant)
                                    <a href="{{ route('intrants.edit', $intrant) }}" class="btn sm gh">Modifier</a>
                                    <x-bascule :action="route('intrants.statut', $intrant)" :id="'menu-int-' . $intrant->id" :nom="$intrant->nom" :actif="$intrant->actif" />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
    {{ $intrants->links() }}
</div>
@endsection
