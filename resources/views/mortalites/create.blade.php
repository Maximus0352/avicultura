@extends('layouts.app')

@section('titre', 'Nouvelle mortalité - Avicultura')

@section('contenu')
<h1 class="h3 mb-3">Enregistrer une mortalité</h1>
<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('mortalites.store') }}" novalidate>
                    @csrf
                    @include('mortalites._form')
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                        <a href="{{ route('mortalites.index') }}" class="btn btn-outline-secondary">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection