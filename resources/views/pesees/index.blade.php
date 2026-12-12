@extends('layouts.app')

@section('titre', 'Pesées - Avicultura')

@php
    $lien = fn ($colonne) => route('pesees.index', array_merge(request()->query(), [
        'tri' => $colonne,
        'sens' => request('tri', 'date_pesee') === $colonne && request('sens', 'desc') === 'asc' ? 'desc' : 'asc',
    ]));
@endphp

@section('contenu')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Pesées</h1>
    @can('create', \App\Models\Pesee::class)
        <a href="{{ route('pesees.create') }}" class="btn btn-primary">Enregistrer une pesée</a>
    @endcan
</div>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<form method="GET" action="{{ route('pesees.index') }}" class="row g-2 mb-3">
    <div class="col-md-4">
        <select name="bande" class="form-select">
            <option value="">Toutes les bandes</option>
            @foreach ($bandes as $bande)
                <option value="{{ $bande->id }}" @selected((string) request('bande') === (string) $bande->id)>{{ $bande->code }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <input type="date" name="du" value="{{ request('du') }}" class="form-control" aria-label="Du">
    </div>
    <div class="col-md-2">
        <input type="date" name="au" value="{{ request('au') }}" class="form-control" aria-label="Au">
    </div>
    <div class="col-md-4">
        <button type="submit" class="btn btn-outline-secondary">Filtrer</button>
        <a href="{{ route('pesees.index') }}" class="btn btn-link">Réinitialiser</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th><a href="{{ $lien('date_pesee') }}" class="text-decoration-none text-reset">Date</a></th>
                    <th>Bande</th>
                    <th class="text-end"><a href="{{ $lien('nombre_sujets') }}" class="text-decoration-none text-reset">Sujets pesés</a></th>
                    <th class="text-end"><a href="{{ $lien('poids_moyen') }}" class="text-decoration-none text-reset">Poids moyen</a></th>
                    <th>Saisi par</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesees as $pesee)
                    <tr>
                        <td>{{ $pesee->date_pesee->format('d/m/Y') }}</td>
                        <td>{{ $pesee->bande->code }}</td>
                        <td class="text-end">{{ number_format($pesee->nombre_sujets, 0, ',', ' ') }}</td>
                        <td class="text-end">{{ number_format($pesee->poids_moyen, 3, ',', ' ') }} kg</td>
                        <td>{{ $pesee->user->nom }}</td>
                        <td class="text-end">
                            @can('update', $pesee)
                                <a href="{{ route('pesees.edit', $pesee) }}" class="btn btn-sm btn-outline-primary">Corriger</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <td colspan="6"><x-vide message="Aucune pesée trouvée." icone="speedometer" :lien="route('pesees.create')" libelle="Enregistrer une pesée" /></td>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $pesees->links() }}</div>
@endsection