@extends('layouts.app')

@section('titre', 'Tableau de bord - Avicultura')

@section('contenu')
<h1 class="h3 mb-3">Tableau de bord administrateur</h1>
<div class="row g-3">
    @foreach (['Exploitations' => $stats['exploitations'], 'Actives' => $stats['actives'], 'Inactives' => $stats['inactives'], 'Utilisateurs' => $stats['utilisateurs']] as $titre => $valeur)
        <div class="col-6 col-lg-3"><div class="card"><div class="card-body">
            <div class="text-secondary small">{{ $titre }}</div><div class="h4 mb-0">{{ $valeur }}</div>
        </div></div></div>
    @endforeach
</div>
@endsection