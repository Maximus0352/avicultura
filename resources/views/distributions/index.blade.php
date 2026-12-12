@extends('layouts.app')

@section('titre', 'Alimentation - Avicultura')

@php
    $lien = fn ($colonne) => route('distributions.index', array_merge(request()->query(), [
        'tri' => $colonne,
        'sens' => request('tri', 'date_distribution') === $colonne && request('sens', 'desc') === 'asc' ? 'desc' : 'asc',
    ]));
@endphp

@section('contenu')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Alimentation</h1>
    @can('create', \App\Models\DistributionAliment::class)
        <a href="{{ route('distributions.create') }}" class="btn btn-primary">Enregistrer une distribution</a>
    @endcan
</div>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<form method="GET" action="{{ route('distributions.index') }}" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="bande" class="form-select">
            <option value="">Toutes les bandes</option>
            @foreach ($bandes as $bande)
                <option value="{{ $bande->id }}" @selected((string) request('bande') === (string) $bande->id)>{{ $bande->code }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <select name="intrant" class="form-select">
            <option value="">Tous les aliments</option>
            @foreach ($intrants as $intrant)
                <option value="{{ $intrant->id }}" @selected((string) request('intrant') === (string) $intrant->id)>{{ $intrant->nom }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <input type="date" name="du" value="{{ request('du') }}" class="form-control" aria-label="Du">
    </div>
    <div class="col-md-2">
        <input type="date" name="au" value="{{ request('au') }}" class="form-control" aria-label="Au">
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn btn-outline-secondary">Filtrer</button>
        <a href="{{ route('distributions.index') }}" class="btn btn-link">Réinitialiser</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th><a href="{{ $lien('date_distribution') }}" class="text-decoration-none text-reset">Date</a></th>
                    <th>Bande</th>
                    <th>Aliment</th>
                    <th class="text-end"><a href="{{ $lien('quantite') }}" class="text-decoration-none text-reset">Quantité</a></th>
                    <th>Saisi par</th>
                    <th>Observation</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($distributions as $distribution)
                    <tr>
                        <td>{{ $distribution->date_distribution->format('d/m/Y') }}</td>
                        <td>{{ $distribution->bande->code }}</td>
                        <td>{{ $distribution->intrant->nom }}</td>
                        <td class="text-end">{{ \App\Models\Intrant::formater($distribution->quantite) }} {{ $distribution->intrant->unite }}</td>
                        <td>{{ $distribution->user->nom }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($distribution->observation, 50) ?: '-' }}</td>
                    </tr>
                @empty
                    <td colspan="6"><x-vide message="Aucune distribution trouvée." icone="basket" :lien="route('distributions.create')" libelle="Enregistrer une distribution" /></td>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $distributions->links() }}</div>
@endsection