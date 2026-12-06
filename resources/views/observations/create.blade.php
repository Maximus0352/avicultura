@extends('layouts.app')

@section('titre', 'Nouvelle observation sanitaire - Avicultura')

@section('contenu')
<h1 class="h3 mb-3">Enregistrer une observation sanitaire</h1>
<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <p class="text-secondary">Le texte est chiffré (RSA-OAEP et AES-GCM) avant son enregistrement. Il ne sera pas conservé en cas d'erreur de saisie : conservez une copie avant d'envoyer.</p>
                <form method="POST" action="{{ route('observations.store') }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="bande_id" class="form-label">Bande</label>
                        <select id="bande_id" name="bande_id" class="form-select @error('bande_id') is-invalid @enderror">
                            <option value="">Choisir une bande en cours</option>
                            @foreach ($bandes as $bande)
                                <option value="{{ $bande->id }}" @selected((string) old('bande_id', request('bande')) === (string) $bande->id)>{{ $bande->code }}</option>
                            @endforeach
                        </select>
                        @error('bande_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <x-champ nom="date_observation" label="Date" type="date" :max="now()->toDateString()" :valeur="now()->toDateString()" />
                    <div class="mb-3">
                        <label for="contenu_observation" class="form-label">Observation</label>
                        <textarea id="contenu_observation" name="contenu_observation" rows="6" maxlength="5000"
                                  class="form-control @error('contenu_observation') is-invalid @enderror"></textarea>
                        @error('contenu_observation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Chiffrer et enregistrer</button>
                        <a href="{{ route('observations.index') }}" class="btn btn-outline-secondary">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection