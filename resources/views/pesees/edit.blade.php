@extends('layouts.app')

@section('titre', 'Corriger une pesée - Avicultura')

@php
    $champs = [
        'date_pesee' => 'Date',
        'nombre_sujets' => 'Nombre de sujets',
        'poids_moyen' => 'Poids moyen',
        'observation' => 'Observation',
    ];
    $format = function ($champ, $valeur) {
        if ($valeur === null || $valeur === '') {
            return '-';
        }
        if ($champ === 'date_pesee') {
            return \Illuminate\Support\Carbon::parse($valeur)->format('d/m/Y');
        }
        if ($champ === 'poids_moyen') {
            return number_format((float) $valeur, 3, ',', ' ') . ' kg';
        }

        return $valeur;
    };
@endphp

@section('contenu')
<h1 class="h3 mb-3">Corriger une pesée</h1>
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('pesees.update', $pesee) }}" novalidate>
                    @csrf
                    @method('PUT')
                    @include('pesees._form')
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Enregistrer la correction</button>
                        <a href="{{ route('pesees.index') }}" class="btn btn-outline-secondary">Retour</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <h2 class="h5">Historique des corrections</h2>
                @forelse ($historique as $entree)
                    <div class="border-bottom py-2">
                        <div class="small text-secondary">{{ $entree['date']->format('d/m/Y H:i') }} - {{ $entree['auteur'] }}</div>
                        <ul class="mb-0">
                            @foreach ($entree['changements'] as $champ => $changement)
                                <li>{{ $champs[$champ] ?? $champ }} : {{ $format($champ, $changement['avant']) }} → {{ $format($champ, $changement['apres']) }}</li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="text-secondary mb-0">Aucune correction enregistrée.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection