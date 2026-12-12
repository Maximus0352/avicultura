@extends('layouts.app')

@section('titre', 'Activités - Avicultura')

@php
    $lien = fn ($colonne) => route('activites.index', array_merge(request()->query(), [
        'tri' => $colonne,
        'sens' => request('tri', 'date_activite') === $colonne && request('sens', 'desc') === 'asc' ? 'desc' : 'asc',
    ]));
@endphp

@section('contenu')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Activités</h1>
    @can('create', \App\Models\Activite::class)
        <a href="{{ route('activites.create') }}" class="btn btn-primary">Enregistrer une activité</a>
    @endcan
</div>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<form method="GET" action="{{ route('activites.index') }}" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="bande" class="form-select">
            <option value="">Toutes les bandes</option>
            @foreach ($bandes as $bande)
                <option value="{{ $bande->id }}" @selected((string) request('bande') === (string) $bande->id)>{{ $bande->code }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="type" class="form-select">
            <option value="">Tous les types</option>
            @foreach (\App\Models\Activite::TYPES as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(request('type') === $valeur)>{{ $libelle }}</option>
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
        <a href="{{ route('activites.index') }}" class="btn btn-link">Réinitialiser</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th><a href="{{ $lien('date_activite') }}" class="text-decoration-none text-reset">Date</a></th>
                    <th>Bande</th>
                    <th><a href="{{ $lien('type') }}" class="text-decoration-none text-reset">Type</a></th>
                    <th>Description</th>
                    <th>Saisi par</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($activites as $activite)
                    <tr>
                        <td>{{ $activite->date_activite->format('d/m/Y') }}</td>
                        <td>{{ $activite->bande->code }}</td>
                        <td>{{ \App\Models\Activite::TYPES[$activite->type] }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($activite->description, 70) }}</td>
                        <td>{{ $activite->user->nom }}</td>
                        <td class="text-end">
                            @can('update', $activite)
                                <a href="{{ route('activites.edit', $activite) }}" class="btn btn-sm btn-outline-primary">Modifier</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <td colspan="6"><x-vide message="Aucune activité trouvée." icone="clipboard-check" :lien="route('activites.create')" libelle="Enregistrer une activité" /></td>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $activites->links() }}</div>
@endsection