@extends('layouts.app')

@section('titre', 'Finances - Avicultura')

@php
    $lien = fn ($colonne) => route('finances.index', array_merge(request()->query(), [
        'tri' => $colonne,
        'sens' => request('tri', 'date_operation') === $colonne && request('sens', 'desc') === 'asc' ? 'desc' : 'asc',
    ]));
    $toutes = \App\Models\OperationFinanciere::CATEGORIES_DEPENSE + \App\Models\OperationFinanciere::CATEGORIES_RECETTE;
@endphp

@section('contenu')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Finances</h1>
    <a href="{{ route('finances.create') }}" class="btn btn-primary">Enregistrer une opération</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card"><div class="card-body">Recettes<div class="h5 mb-0 text-success">{{ number_format($totaux['recettes'], 2, ',', ' ') }} Ar</div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body">Dépenses<div class="h5 mb-0 text-danger">{{ number_format($totaux['depenses'], 2, ',', ' ') }} Ar</div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body">Solde<div class="h5 mb-0 {{ $totaux['solde'] < 0 ? 'text-danger' : 'text-success' }}">{{ number_format($totaux['solde'], 2, ',', ' ') }} Ar</div></div></div></div>
</div>

<form method="GET" action="{{ route('finances.index') }}" class="row g-2 mb-3">
    <div class="col-md-2">
        <select name="type" class="form-select">
            <option value="">Tous les types</option>
            <option value="depense" @selected(request('type') === 'depense')>Dépenses</option>
            <option value="recette" @selected(request('type') === 'recette')>Recettes</option>
        </select>
    </div>
    <div class="col-md-2">
        <select name="categorie" class="form-select">
            <option value="">Toutes catégories</option>
            @foreach ($toutes as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(request('categorie') === $valeur)>{{ $libelle }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="bande" class="form-select">
            <option value="">Toutes les bandes</option>
            @foreach ($bandes as $bande)
                <option value="{{ $bande->id }}" @selected((string) request('bande') === (string) $bande->id)>{{ $bande->code }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><input type="date" name="du" value="{{ $du }}" class="form-control" aria-label="Du"></div>
    <div class="col-md-2"><input type="date" name="au" value="{{ $au }}" class="form-control" aria-label="Au"></div>
    <div class="col-md-2">
        <button type="submit" class="btn btn-outline-secondary">Filtrer</button>
        <a href="{{ route('finances.index') }}" class="btn btn-link">Réinitialiser</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th><a href="{{ $lien('date_operation') }}" class="text-decoration-none text-reset">Date</a></th>
                    <th>Type</th>
                    <th><a href="{{ $lien('categorie') }}" class="text-decoration-none text-reset">Catégorie</a></th>
                    <th>Bande</th>
                    <th class="text-end"><a href="{{ $lien('montant') }}" class="text-decoration-none text-reset">Montant</a></th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($operations as $operation)
                    <tr>
                        <td>{{ $operation->date_operation->format('d/m/Y') }}</td>
                        <td><span class="badge {{ $operation->type === 'recette' ? 'bg-success' : 'bg-danger' }}">{{ $operation->type === 'recette' ? 'Recette' : 'Dépense' }}</span></td>
                        <td>{{ $toutes[$operation->categorie] }}</td>
                        <td>{{ $operation->bande?->code ?? '-' }}</td>
                        <td class="text-end">{{ number_format($operation->montant, 2, ',', ' ') }} Ar</td>
                        <td>{{ \Illuminate\Support\Str::limit($operation->description, 50) ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-vide message="Aucune opération trouvée." icone="graph-up-arrow" :lien="route('finances.create')" libelle="Enregistrer une opération" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $operations->links() }}</div>
@endsection