@extends('layouts.app')

@section('titre', 'Corriger une mortalité - Avicultura')

@php
    $champs = ['date_mortalite' => 'Date', 'quantite' => 'Quantité', 'motif' => 'Motif', 'observation' => 'Observation'];
    $format = function ($champ, $valeur) {
        if ($valeur === null || $valeur === '') {
            return '-';
        }
        if ($champ === 'date_mortalite') {
            return \Illuminate\Support\Carbon::parse($valeur)->format('d/m/Y');
        }
        if ($champ === 'motif') {
            return \App\Models\Mortalite::MOTIFS[$valeur] ?? $valeur;
        }

        return $valeur;
    };
@endphp

@section('contenu')
<h1 class="h3 mb-3">Corriger une mortalité</h1>
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('mortalites.update', $mortalite) }}" novalidate>
                    @csrf
                    @method('PUT')
                    @include('mortalites._form')
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Enregistrer la correction</button>
                        <a href="{{ route('mortalites.index') }}" class="btn btn-outline-secondary">Retour</a>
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