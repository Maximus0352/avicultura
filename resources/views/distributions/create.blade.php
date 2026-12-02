@extends('layouts.app')

@section('titre', 'Nouvelle distribution - Avicultura')

@section('contenu')
<h1 class="h3 mb-3">Enregistrer une distribution d'aliment</h1>
<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('distributions.store') }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="bande_id" class="form-label">Bande</label>
                        <select id="bande_id" name="bande_id" class="form-select @error('bande_id') is-invalid @enderror">
                            <option value="">Choisir une bande en cours</option>
                            @foreach ($bandes as $bande)
                                <option value="{{ $bande->id }}" @selected((string) old('bande_id', request('bande')) === (string) $bande->id)>{{ $bande->code }}</option>
                            @endforeach
                        </select>
                        @error('bande_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="intrant_id" class="form-label">Aliment</label>
                        <select id="intrant_id" name="intrant_id" class="form-select @error('intrant_id') is-invalid @enderror">
                            <option value="">Choisir un aliment</option>
                            @foreach ($intrants as $intrant)
                                <option value="{{ $intrant->id }}" @selected((string) old('intrant_id') === (string) $intrant->id)>
                                    {{ $intrant->nom }} ({{ \App\Models\Intrant::formater($intrant->stock_actuel) }} {{ $intrant->unite }} en stock)
                                </option>
                            @endforeach
                        </select>
                        @error('intrant_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <x-champ nom="date_distribution" label="Date" type="date" :max="now()->toDateString()" :valeur="now()->toDateString()" />
                    <x-champ nom="quantite" label="Quantité distribuée" type="number" step="0.001" min="0.001" />
                    <div class="mb-3">
                        <label for="observation" class="form-label">Observation (facultatif)</label>
                        <textarea id="observation" name="observation" rows="3"
                                  class="form-control @error('observation') is-invalid @enderror">{{ old('observation') }}</textarea>
                        @error('observation')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                        <a href="{{ route('distributions.index') }}" class="btn btn-outline-secondary">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection