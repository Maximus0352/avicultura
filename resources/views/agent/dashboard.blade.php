@extends('layouts.app')

@section('titre', 'Mon tableau de bord - Avicultura')

@section('contenu')
<h1 class="h3 mb-3">Mon tableau de bord</h1>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body"><div class="text-secondary small">Bandes en cours</div><div class="h4 mb-0">{{ $bandes->count() }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body"><div class="text-secondary small">Stocks critiques</div><div class="h4 mb-0 {{ $critiques->count() ? 'text-danger' : '' }}">{{ $critiques->count() }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body"><div class="text-secondary small">Alertes actives</div><div class="h4 mb-0 {{ $alertes ? 'text-danger' : '' }}">{{ $alertes }}</div></div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-body">
        <h2 class="h6">Bandes en cours</h2>
        @forelse ($bandes as $bande)
            <div class="border-bottom py-1"><a href="{{ route('bandes.show', $bande) }}">{{ $bande->code }}</a></div>
        @empty
            <p class="text-secondary mb-0">Aucune bande en cours.</p>
        @endforelse
    </div></div></div>
    <div class="col-lg-4"><div class="card"><div class="card-body">
        <h2 class="h6">Dernières distributions</h2>
        @forelse ($distributions as $distribution)
            <div class="border-bottom py-1">{{ $distribution->date_distribution->format('d/m') }} - {{ $distribution->bande->code }} : {{ \App\Models\Intrant::formater($distribution->quantite) }} {{ $distribution->intrant->unite }}</div>
        @empty
            <p class="text-secondary mb-0">Aucune distribution.</p>
        @endforelse
    </div></div></div>
    <div class="col-lg-4"><div class="card"><div class="card-body">
        <h2 class="h6">Stocks critiques</h2>
        @forelse ($critiques as $intrant)
            <div class="border-bottom py-1">{{ $intrant->nom }} : {{ \App\Models\Intrant::formater($intrant->stock_actuel) }} {{ $intrant->unite }}</div>
        @empty
            <p class="text-secondary mb-0">Aucun stock critique.</p>
        @endforelse
    </div></div></div>
</div>
@endsection