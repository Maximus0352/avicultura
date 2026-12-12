@extends('layouts.app')

@section('titre', 'Ventes - Avicultura')

@php
    $lien = fn ($colonne) => route('ventes.index', array_merge(request()->query(), [
        'tri' => $colonne,
        'sens' => request('tri', 'date_vente') === $colonne && request('sens', 'desc') === 'asc' ? 'desc' : 'asc',
    ]));
@endphp

@section('contenu')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Ventes</h1>
    <a href="{{ route('ventes.create') }}" class="btn btn-primary">Enregistrer une vente</a>
</div>

<form method="GET" action="{{ route('ventes.index') }}" class="row g-2 mb-3">
    <div class="col-md-4">
        <select name="bande" class="form-select">
            <option value="">Toutes les bandes</option>
            @foreach ($bandes as $bande)
                <option value="{{ $bande->id }}" @selected((string) request('bande') === (string) $bande->id)>{{ $bande->code }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><input type="date" name="du" value="{{ request('du') }}" class="form-control" aria-label="Du"></div>
    <div class="col-md-2"><input type="date" name="au" value="{{ request('au') }}" class="form-control" aria-label="Au"></div>
    <div class="col-md-4">
        <button type="submit" class="btn btn-outline-secondary">Filtrer</button>
        <a href="{{ route('ventes.index') }}" class="btn btn-link">Réinitialiser</a>
    </div>
</form>

<div class="card mb-3">
    <div class="card-body">Total des ventes : <strong>{{ number_format($total, 2, ',', ' ') }} Ar</strong></div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th><a href="{{ $lien('date_vente') }}" class="text-decoration-none text-reset">Date</a></th>
                    <th>Bande</th>
                    <th class="text-end"><a href="{{ $lien('nombre_sujets') }}" class="text-decoration-none text-reset">Sujets</a></th>
                    <th class="text-end"><a href="{{ $lien('montant_total') }}" class="text-decoration-none text-reset">Montant</a></th>
                    <th>Saisi par</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ventes as $vente)
                    <tr>
                        <td>{{ $vente->date_vente->format('d/m/Y') }}</td>
                        <td>{{ $vente->bande->code }}</td>
                        <td class="text-end">{{ number_format($vente->nombre_sujets, 0, ',', ' ') }}</td>
                        <td class="text-end">{{ number_format($vente->montant_total, 2, ',', ' ') }} Ar</td>
                        <td>{{ $vente->user->nom }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-vide message="Aucune vente trouvée." icone="cash-coin" :lien="route('ventes.create')" libelle="Enregistrer une vente" /></td></tr>                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $ventes->links() }}</div>
@endsection