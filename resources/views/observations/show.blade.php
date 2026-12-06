@extends('layouts.app')

@section('titre', 'Observation sanitaire - Avicultura')

@section('contenu')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Observation sanitaire</h1>
    <a href="{{ route('observations.index') }}" class="btn btn-outline-secondary">Retour à la liste</a>
</div>
<div class="card">
    <div class="card-body">
        <dl class="row">
            <dt class="col-sm-3">Bande</dt><dd class="col-sm-9">{{ $observation->bande->code }}</dd>
            <dt class="col-sm-3">Date</dt><dd class="col-sm-9">{{ $observation->date_observation->format('d/m/Y') }}</dd>
            <dt class="col-sm-3">Rédigée par</dt><dd class="col-sm-9">{{ $observation->user->nom }}</dd>
        </dl>
        <div class="border rounded p-3 bg-light">{!! nl2br(e($texte)) !!}</div>
        <p class="text-secondary small mt-3 mb-0">Contenu déchiffré à la demande. Cette consultation est journalisée.</p>
    </div>
</div>
@endsection