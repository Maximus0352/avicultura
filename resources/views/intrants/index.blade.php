@extends('layouts.app')

@section('titre', 'Intrants et stocks - Avicultura')

@php
    $lien = fn ($colonne) => route('intrants.index', array_merge(request()->query(), [
        'tri' => $colonne,
        'sens' => request('tri', 'nom') === $colonne && request('sens', 'asc') === 'asc' ? 'desc' : 'asc',
    ]));
@endphp

@section('contenu')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Intrants et stocks</h1>
    @can('create', \App\Models\Intrant::class)
        <a href="{{ route('intrants.create') }}" class="btn btn-primary">Nouvel intrant</a>
    @endcan
</div>

<form method="GET" action="{{ route('intrants.index') }}" class="row g-2 mb-3">
    <div class="col-md-3">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Rechercher par nom">
    </div>
    <div class="col-md-2">
        <select name="categorie" class="form-select">
            <option value="">Toutes les catégories</option>
            @foreach (\App\Models\Intrant::CATEGORIES as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(request('categorie') === $valeur)>{{ $libelle }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="actif" class="form-select">
            <option value="">Actifs et inactifs</option>
            <option value="1" @selected(request('actif') === '1')>Actifs</option>
            <option value="0" @selected(request('actif') === '0')>Inactifs</option>
        </select>
    </div>
    <div class="col-md-2 d-flex align-items-center">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="critique" value="1" id="critique" @checked(request('critique') === '1')>
            <label class="form-check-label" for="critique">Critiques seulement</label>
        </div>
    </div>
    <div class="col-md-3">
        <button type="submit" class="btn btn-outline-secondary">Filtrer</button>
        <a href="{{ route('intrants.index') }}" class="btn btn-link">Réinitialiser</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th><a href="{{ $lien('nom') }}" class="text-decoration-none text-reset">Nom</a></th>
                    <th><a href="{{ $lien('categorie') }}" class="text-decoration-none text-reset">Catégorie</a></th>
                    <th class="text-end"><a href="{{ $lien('stock_actuel') }}" class="text-decoration-none text-reset">Stock</a></th>
                    <th class="text-end"><a href="{{ $lien('seuil_critique') }}" class="text-decoration-none text-reset">Seuil</a></th>
                    <th class="text-end"><a href="{{ $lien('prix_unitaire') }}" class="text-decoration-none text-reset">Prix unitaire</a></th>
                    <th>Statut</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($intrants as $intrant)
                    <tr>
                        <td>{{ $intrant->nom }}</td>
                        <td>{{ \App\Models\Intrant::CATEGORIES[$intrant->categorie] }}</td>
                        <td class="text-end">
                            {{ \App\Models\Intrant::formater($intrant->stock_actuel) }} {{ $intrant->unite }}
                            @if ($intrant->estCritique())
                                <span class="badge bg-danger ms-1">Critique</span>
                            @endif
                        </td>
                        <td class="text-end">{{ \App\Models\Intrant::formater($intrant->seuil_critique) }} {{ $intrant->unite }}</td>
                        <td class="text-end">{{ \App\Models\Intrant::formater($intrant->prix_unitaire, 2) }} Ar</td>
                        <td>
                            <span class="badge {{ $intrant->actif ? 'bg-success' : 'bg-secondary' }}">
                                {{ $intrant->actif ? 'Actif' : 'Inactif' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('intrants.show', $intrant) }}" class="btn btn-sm btn-outline-secondary">Voir</a>
                            @can('update', $intrant)
                                <a href="{{ route('intrants.edit', $intrant) }}" class="btn btn-sm btn-outline-primary">Modifier</a>
                                <form method="POST" action="{{ route('intrants.statut', $intrant) }}" class="d-inline"
                                      onsubmit="return confirm('Confirmer le changement de statut ?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                                        {{ $intrant->actif ? 'Désactiver' : 'Activer' }}
                                    </button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <td colspan="7">
                        @can('create', \App\Models\Intrant::class)
                            <x-vide message="Aucun intrant trouvé." icone="box-seam" :lien="route('intrants.create')" libelle="Nouvel intrant" />
                        @else
                            <x-vide message="Aucun intrant trouvé." icone="box-seam" />
                        @endcan
                    </td>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $intrants->links() }}</div>
@endsection