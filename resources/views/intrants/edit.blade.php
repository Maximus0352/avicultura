@extends('layouts.app')

@section('titre', 'Modifier l\'intrant - Avicultura')

@section('contenu')
<h1 class="h3 mb-3">Modifier l'intrant</h1>
<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <p class="text-secondary">
                    Stock actuel : <strong>{{ \App\Models\Intrant::formater($intrant->stock_actuel) }} {{ $intrant->unite }}</strong>.
                    Le stock ne se modifie que par des mouvements.
                </p>
                <form method="POST" action="{{ route('intrants.update', $intrant) }}" novalidate>
                    @csrf
                    @method('PUT')
                    @include('intrants._form')
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                        <a href="{{ route('intrants.index') }}" class="btn btn-outline-secondary">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection