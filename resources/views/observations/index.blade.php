@extends('layouts.app')

@section('titre', 'Observations sanitaires - Avicultura')

@section('contenu')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Observations sanitaires</h1>
    <a href="{{ route('observations.create') }}" class="btn btn-primary">Enregistrer une observation</a>
</div>

<form method="GET" action="{{ route('observations.index') }}" class="row g-2 mb-3">
    <div class="col-md-4">
        <select name="bande" class="form-select">
            <option value="">Toutes les bandes</option>
            @foreach ($bandes as $bande)
                <option value="{{ $bande->id }}" @selected((string) request('bande') === (string) $bande->id)>{{ $bande->code }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <button type="submit" class="btn btn-outline-secondary">Filtrer</button>
        <a href="{{ route('observations.index') }}" class="btn btn-link">Réinitialiser</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Date</th><th>Bande</th><th>Rédigée par</th><th>Contenu</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                @forelse ($observations as $observation)
                    <tr>
                        <td>{{ $observation->date_observation->format('d/m/Y') }}</td>
                        <td>{{ $observation->bande->code }}</td>
                        <td>{{ $observation->user->nom }}</td>
                        <td><span class="badge bg-secondary">Chiffré</span></td>
                        <td class="text-end">
                            @can('view', $observation)
                                <a href="{{ route('observations.show', $observation) }}" class="btn btn-sm btn-outline-primary">Lire</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-vide message="Aucune observation." icone="file-earmark-lock" :lien="route('observations.create')" libelle="Enregistrer une observation" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $observations->links() }}</div>
@endsection