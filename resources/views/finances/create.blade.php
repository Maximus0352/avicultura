@extends('layouts.app')

@section('titre', 'Nouvelle opération - Avicultura')

@section('contenu')
<h1 class="h3 mb-3">Enregistrer une opération financière</h1>
<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('finances.store') }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="type" class="form-label">Type</label>
                        <select id="type" name="type" class="form-select @error('type') is-invalid @enderror">
                            <option value="depense" @selected(old('type', 'depense') === 'depense')>Dépense</option>
                            <option value="recette" @selected(old('type') === 'recette')>Recette (catégorie « autre »)</option>
                        </select>
                        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="categorie" class="form-label">Catégorie</label>
                        <select id="categorie" name="categorie" class="form-select @error('categorie') is-invalid @enderror">
                            @foreach (\App\Models\OperationFinanciere::CATEGORIES_DEPENSE as $valeur => $libelle)
                                <option value="{{ $valeur }}" @selected(old('categorie', 'aliment') === $valeur)>{{ $libelle }}</option>
                            @endforeach
                        </select>
                        @error('categorie')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <x-champ nom="montant" label="Montant (Ar)" type="number" step="0.01" min="0.01" />
                    <x-champ nom="date_operation" label="Date" type="date" :max="now()->toDateString()" :valeur="now()->toDateString()" />
                    <div class="mb-3">
                        <label for="bande_id" class="form-label">Bande (facultatif)</label>
                        <select id="bande_id" name="bande_id" class="form-select @error('bande_id') is-invalid @enderror">
                            <option value="">Exploitation entière</option>
                            @foreach ($bandes as $bande)
                                <option value="{{ $bande->id }}" @selected((string) old('bande_id') === (string) $bande->id)>{{ $bande->code }}</option>
                            @endforeach
                        </select>
                        @error('bande_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="activite_id" class="form-label">Activité liée (facultatif, impose sa bande)</label>
                        <select id="activite_id" name="activite_id" class="form-select @error('activite_id') is-invalid @enderror">
                            <option value="">Aucune</option>
                            @foreach ($activites as $activite)
                                <option value="{{ $activite->id }}" @selected((string) old('activite_id') === (string) $activite->id)>
                                    {{ $activite->date_activite->format('d/m/Y') }} - {{ \App\Models\Activite::TYPES[$activite->type] }} ({{ $activite->bande->code }})
                                </option>
                            @endforeach
                        </select>
                        @error('activite_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description (facultatif)</label>
                        <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                        <a href="{{ route('finances.index') }}" class="btn btn-outline-secondary">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    const types = document.getElementById('type');
    const categories = document.getElementById('categorie');
    const options = {
        depense: @json(\App\Models\OperationFinanciere::CATEGORIES_DEPENSE),
        recette: { autre: 'Autre' },
    };
    function remplir() {
        const choix = categories.value;
        categories.innerHTML = '';
        Object.entries(options[types.value]).forEach(([valeur, libelle]) => {
            const option = new Option(libelle, valeur, false, valeur === choix);
            categories.add(option);
        });
    }
    types.addEventListener('change', remplir);
    remplir();
</script>
@endsection