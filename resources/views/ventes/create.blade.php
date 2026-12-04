@extends('layouts.app')

@section('titre', 'Nouvelle vente - Avicultura')

@section('contenu')
<h1 class="h3 mb-3">Enregistrer une vente</h1>
<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('ventes.store') }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="bande_id" class="form-label">Bande</label>
                        <select id="bande_id" name="bande_id" class="form-select @error('bande_id') is-invalid @enderror">
                            <option value="">Choisir une bande en cours</option>
                            @foreach ($bandes as $bande)
                                <option value="{{ $bande->id }}" @selected((string) old('bande_id', request('bande')) === (string) $bande->id)>
                                    {{ $bande->code }} ({{ number_format($bande->vivant, 0, ',', ' ') }} vivants)
                                </option>
                            @endforeach
                        </select>
                        @error('bande_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <x-champ nom="date_vente" label="Date de vente" type="date" :max="now()->toDateString()" :valeur="now()->toDateString()" />
                    <x-champ nom="nombre_sujets" label="Nombre de sujets vendus" type="number" min="1" />
                    <x-champ nom="montant_total" label="Montant total (Ar)" type="number" step="0.01" min="0.01" />
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                        <a href="{{ route('ventes.index') }}" class="btn btn-outline-secondary">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection