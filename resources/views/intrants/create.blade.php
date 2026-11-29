@extends('layouts.app')

@section('titre', 'Nouvel intrant - Avicultura')

@section('contenu')
<h1 class="h3 mb-3">Nouvel intrant</h1>
<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('intrants.store') }}" novalidate>
                    @csrf
                    @include('intrants._form')
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Créer</button>
                        <a href="{{ route('intrants.index') }}" class="btn btn-outline-secondary">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection