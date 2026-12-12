@extends('layouts.app')

@section('titre', 'Mortalités - Avicultura')

@php
    $lien = fn ($colonne) => route('mortalites.index', array_merge(request()->query(), [
        'tri' => $colonne,
        'sens' => request('tri', 'date_mortalite') === $colonne && request('sens', 'desc') === 'asc' ? 'desc' : 'asc',
    ]));
@endphp

@section('contenu')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Mortalités</h1>
    @can('create', \App\Models\Mortalite::class)
        <a href="{{ route('mortalites.create') }}" class="btn btn-primary">Enregistrer une mortalité</a>
    @endcan
</div>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<form method="GET" action="{{ route('mortalites.index') }}" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="bande" class="form-select">
            <option value="">Toutes les bandes</option>
            @foreach ($bandes as $bande)
                <option value="{{ $bande->id }}" @selected((string) request('bande') === (string) $bande->id)>{{ $bande->code }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="motif" class="form-select">
            <option value="">Tous les motifs</option>
            @foreach (\App\Models\Mortalite::MOTIFS as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(request('motif') === $valeur)>{{ $libelle }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <input type="date" name="du" value="{{ request('du') }}" class="form-control" aria-label="Du">
    </div>
    <div class="col-md-2">
        <input type="date" name="au" value="{{ request('au') }}" class="form-control" aria-label="Au">
    </div>
    <div class="col-md-3">
        <button type="submit" class="btn btn-outline-secondary">Filtrer</button>
        <a href="{{ route('mortalites.index') }}" class="btn btn-link">Réinitialiser</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th><a href="{{ $lien('date_mortalite') }}" class="text-decoration-none text-reset">Date</a></th>
                    <th>Bande</th>
                    <th class="text-end"><a href="{{ $lien('quantite') }}" class="text-decoration-none text-reset">Quantité</a></th>
                    <th><a href="{{ $lien('motif') }}" class="text-decoration-none text-reset">Motif</a></th>
                    <th>Saisi par</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($mortalites as $mortalite)
                    <tr>
                        <td>{{ $mortalite->date_mortalite->format('d/m/Y') }}</td>
                        <td>{{ $mortalite->bande->code }}</td>
                        <td class="text-end">{{ number_format($mortalite->quantite, 0, ',', ' ') }}</td>
                        <td>{{ \App\Models\Mortalite::MOTIFS[$mortalite->motif] }}</td>
                        <td>{{ $mortalite->user->nom }}</td>
                        <td class="text-end">
                            @can('update', $mortalite)
                                <a href="{{ route('mortalites.edit', $mortalite) }}" class="btn btn-sm btn-outline-primary">Corriger</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <td colspan="6"><x-vide message="Aucune mortalité trouvée." icone="heart-pulse" :lien="route('mortalites.create')" libelle="Enregistrer une mortalité" /></td>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $mortalites->links() }}</div>
@endsection