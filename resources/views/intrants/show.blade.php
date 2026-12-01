@extends('layouts.app')

@section('titre', $intrant->nom . ' - Avicultura')

@php
    $estResponsable = auth()->user()->estResponsable();
    $types = $estResponsable
        ? ['entree' => 'Entrée', 'sortie' => 'Sortie', 'ajustement_hausse' => 'Ajustement : augmentation', 'ajustement_baisse' => 'Ajustement : diminution']
        : ['sortie' => 'Sortie'];
@endphp

@section('contenu')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">
        {{ $intrant->nom }}
        <span class="badge {{ $intrant->actif ? 'bg-success' : 'bg-secondary' }}">{{ $intrant->actif ? 'Actif' : 'Inactif' }}</span>
        @if ($intrant->estCritique())
            <span class="badge bg-danger">Critique</span>
        @endif
    </h1>
    <a href="{{ route('intrants.index') }}" class="btn btn-outline-secondary">Retour à la liste</a>
</div>

@error('intrant_id')
    <div class="alert alert-danger">{{ $message }}</div>
@enderror

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-6">Catégorie</dt>
                    <dd class="col-sm-6">{{ \App\Models\Intrant::CATEGORIES[$intrant->categorie] }}</dd>
                    <dt class="col-sm-6">Stock actuel</dt>
                    <dd class="col-sm-6"><strong>{{ \App\Models\Intrant::formater($intrant->stock_actuel) }} {{ $intrant->unite }}</strong></dd>
                    <dt class="col-sm-6">Seuil critique</dt>
                    <dd class="col-sm-6">{{ \App\Models\Intrant::formater($intrant->seuil_critique) }} {{ $intrant->unite }}</dd>
                    <dt class="col-sm-6">Prix unitaire</dt>
                    <dd class="col-sm-6">{{ \App\Models\Intrant::formater($intrant->prix_unitaire, 2) }} Ar</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        @can('mouvementer', $intrant)
            <div class="card">
                <div class="card-body">
                    <h2 class="h5">Enregistrer un mouvement</h2>
                    @if (! $intrant->actif)
                        <p class="text-secondary mb-0">Cet intrant est inactif : aucun mouvement n'est possible.</p>
                    @else
                        <form method="POST" action="{{ route('intrants.mouvements.store', $intrant) }}" novalidate>
                            @csrf
                            <div class="mb-3">
                                <label for="type" class="form-label">Type</label>
                                <select id="type" name="type" class="form-select @error('type') is-invalid @enderror">
                                    @foreach ($types as $valeur => $libelle)
                                        <option value="{{ $valeur }}" @selected(old('type', array_key_first($types)) === $valeur)>{{ $libelle }}</option>
                                    @endforeach
                                </select>
                                @error('type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <x-champ nom="quantite" :label="'Quantité (' . $intrant->unite . ')'" type="number" step="0.001" min="0.001" />
                            <x-champ nom="motif" label="Motif (obligatoire pour un ajustement)" maxlength="255" />
                            <button type="submit" class="btn btn-primary">Enregistrer le mouvement</button>
                        </form>
                    @endif
                </div>
            </div>
        @endcan
    </div>
</div>

<form method="GET" action="{{ route('intrants.show', $intrant) }}" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="type" class="form-select">
            <option value="">Tous les types</option>
            @foreach (\App\Models\MouvementStock::TYPES as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(request('type') === $valeur)>{{ $libelle }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <button type="submit" class="btn btn-outline-secondary">Filtrer</button>
        <a href="{{ route('intrants.show', $intrant) }}" class="btn btn-link">Réinitialiser</a>
    </div>
</form>

<div class="card">
    <div class="card-header">Historique des mouvements</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th class="text-end">Quantité</th>
                    <th>Motif</th>
                    <th>Par</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($mouvements as $mouvement)
                    <tr>
                        <td>{{ $mouvement->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ \App\Models\MouvementStock::TYPES[$mouvement->type] }}</td>
                        <td class="text-end">
                            {{ $mouvement->estEntrant() ? '+' : '−' }}{{ \App\Models\Intrant::formater($mouvement->quantite) }} {{ $intrant->unite }}
                        </td>
                        <td>{{ $mouvement->motif ?? '-' }}</td>
                        <td>{{ $mouvement->user->nom }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-secondary py-4">Aucun mouvement enregistré.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $mouvements->links() }}</div>
@endsection