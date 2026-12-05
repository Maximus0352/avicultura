@extends('layouts.app')

@section('titre', 'Tableau de bord - Avicultura')

@php
    $carte = fn ($titre, $valeur, $classe = '') => compact('titre', 'valeur', 'classe');
    $cartes = [
        $carte('Poulaillers', $stats['poulaillers']),
        $carte('Bandes en cours', $stats['bandes_en_cours']),
        $carte('Bandes terminées', $stats['bandes_terminees']),
        $carte('Effectif vivant', number_format($stats['effectif_vivant'], 0, ',', ' ')),
        $carte('Stocks critiques', $stats['stocks_critiques'], $stats['stocks_critiques'] > 0 ? 'text-danger' : ''),
        $carte('Alertes actives', $stats['alertes_actives'], $stats['alertes_actives'] > 0 ? 'text-danger' : ''),
        $carte('Taux de mortalité', number_format($stats['taux_mortalite'], 2, ',', ' ') . ' %'),
        $carte('Taux d\'occupation', number_format($stats['taux_occupation'], 1, ',', ' ') . ' %'),
    ];
@endphp

@section('contenu')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Tableau de bord</h1>
    <form method="GET" action="{{ route('dashboard') }}" class="d-flex gap-2">
        <input type="date" name="du" value="{{ $du }}" class="form-control" aria-label="Du">
        <input type="date" name="au" value="{{ $au }}" class="form-control" aria-label="Au">
        <button type="submit" class="btn btn-outline-secondary">Appliquer</button>
    </form>
</div>

<div class="row g-3 mb-3">
    @foreach ($cartes as $c)
        <div class="col-6 col-lg-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-secondary small">{{ $c['titre'] }}</div>
                <div class="h4 mb-0 {{ $c['classe'] }}">{{ $c['valeur'] }}</div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card"><div class="card-body">Recettes<div class="h5 mb-0 text-success">{{ number_format($stats['finances']['recettes'], 2, ',', ' ') }} Ar</div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body">Dépenses<div class="h5 mb-0 text-danger">{{ number_format($stats['finances']['depenses'], 2, ',', ' ') }} Ar</div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body">Solde<div class="h5 mb-0 {{ $stats['finances']['solde'] < 0 ? 'text-danger' : 'text-success' }}">{{ number_format($stats['finances']['solde'], 2, ',', ' ') }} Ar</div></div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card"><div class="card-body">
            <h2 class="h6">Recettes et dépenses par semaine</h2>
            @if (count($stats['graphique']['labels']))
                <canvas id="graphique" height="120"></canvas>
            @else
                <p class="text-secondary mb-0">Aucune opération sur la période.</p>
            @endif
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card"><div class="card-body">
            <h2 class="h6">Activités récentes</h2>
            @forelse ($activites as $activite)
                <div class="border-bottom py-1">
                    {{ $activite->date_activite->format('d/m/Y') }} - {{ \App\Models\Activite::TYPES[$activite->type] }}
                    <span class="text-secondary">({{ $activite->bande->code }})</span>
                </div>
            @empty
                <p class="text-secondary mb-0">Aucune activité.</p>
            @endforelse
        </div></div>
    </div>
</div>

@if (count($stats['graphique']['labels']))
    <script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
    <script>
        new Chart(document.getElementById('graphique'), {
            type: 'bar',
            data: {
                labels: @json($stats['graphique']['labels']),
                datasets: [
                    { label: 'Recettes', data: @json($stats['graphique']['recettes']), backgroundColor: '#2F6B3A' },
                    { label: 'Dépenses', data: @json($stats['graphique']['depenses']), backgroundColor: '#E0A526' }
                ]
            },
            options: { responsive: true, scales: { y: { beginAtZero: true } } }
        });
    </script>
@endif
@endsection