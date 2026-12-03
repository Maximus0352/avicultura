@extends('layouts.app')

@section('titre', 'Alertes - Avicultura')

@php
    $libelles = [
        'toutes' => 'Toutes',
        'actives' => 'Actives (non lues et lues)',
        'non_lue' => 'Non lues',
        'lue' => 'Lues',
        'resolue' => 'Résolues',
    ];
    $badges = [
        'non_lue' => ['bg-danger', 'Non lue'],
        'lue' => ['bg-warning text-dark', 'Lue'],
        'resolue' => ['bg-success', 'Résolue'],
    ];
    $lien = fn ($colonne) => route('alertes.index', array_merge(request()->query(), [
        'tri' => $colonne,
        'sens' => request('tri', 'date_alerte') === $colonne && request('sens', 'desc') === 'asc' ? 'desc' : 'asc',
    ]));
@endphp

@section('contenu')
<h1 class="h3 mb-3">Alertes de stock</h1>

<form method="GET" action="{{ route('alertes.index') }}" class="row g-2 mb-3">
    <div class="col-md-4">
        <select name="statut" class="form-select">
            @foreach ($libelles as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected($statut === $valeur)>{{ $libelle }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <button type="submit" class="btn btn-outline-secondary">Filtrer</button>
        <a href="{{ route('alertes.index') }}" class="btn btn-link">Réinitialiser</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th><a href="{{ $lien('date_alerte') }}" class="text-decoration-none text-reset">Date</a></th>
                    <th>Intrant</th>
                    <th>Message</th>
                    <th><a href="{{ $lien('statut') }}" class="text-decoration-none text-reset">Statut</a></th>
                    <th>Résolue le</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($alertes as $alerte)
                    <tr class="{{ $alerte->statut === 'resolue' ? 'table-light text-secondary' : '' }}">
                        <td>{{ $alerte->date_alerte->format('d/m/Y H:i') }}</td>
                        <td>
                            @if ($alerte->intrant)
                                <a href="{{ route('intrants.show', $alerte->intrant) }}">{{ $alerte->intrant->nom }}</a>
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $alerte->message }}</td>
                        <td><span class="badge {{ $badges[$alerte->statut][0] }}">{{ $badges[$alerte->statut][1] }}</span></td>
                        <td>{{ $alerte->date_resolution?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td class="text-end">
                            @if ($alerte->statut === 'non_lue')
                                @can('marquerLue', $alerte)
                                    <form method="POST" action="{{ route('alertes.lue', $alerte) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Marquer comme lue</button>
                                    </form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-4">Aucune alerte trouvée.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $alertes->links() }}</div>
@endsection