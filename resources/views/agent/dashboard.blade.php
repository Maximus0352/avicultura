@extends('layouts.app')

@section('titre', 'Mon tableau de bord - Avicultura')

@section('contenu')
<x-entete :titre="'Bonjour ' . auth()->user()->nom"
          :sous-titre="ucfirst(now()->locale('fr')->isoFormat('dddd D MMMM YYYY')) . '. ' . $bandes->count() . ($bandes->count() > 1 ? ' bandes à suivre' : ' bande à suivre') . ' aujourd\'hui.'">
    <a class="btn pr" href="{{ route('mortalites.create') }}"><x-icone nom="pulse" :taille="16" />Enregistrer une mortalité</a>
    <a class="btn" href="{{ route('pesees.create') }}"><x-icone nom="scale" :taille="16" />Nouvelle pesée</a>
    <a class="btn" href="{{ route('distributions.create') }}"><x-icone nom="wheat" :taille="16" />Distribution</a>
</x-entete>

<div class="dash">
    <div class="kpis" style="--n:3;--nt:3">
        <div class="kpi"><span><x-icone nom="layers" :taille="15" />Bandes en cours</span><strong>{{ $bandes->count() }}</strong></div>
        <div class="kpi"><span><x-icone nom="box" :taille="15" />Stocks critiques</span><strong>{{ $critiques->count() }}</strong></div>
        <div class="kpi"><span><x-icone nom="bell" :taille="15" />Alertes actives</span><strong>{{ $alertes }}</strong></div>
    </div>

    <div class="c2">
        <div class="card">
            <div class="ch"><h3>Bandes en cours</h3><a href="{{ route('bandes.index') }}">Toutes les bandes</a></div>
            @if ($bandes->isEmpty())
                <x-vide message="Aucune bande en cours." icone="layers" />
            @else
                <x-bandes-en-cours :bandes="$bandes" />
            @endif
        </div>

        <div class="stack">
            <div class="card">
                <div class="ch"><h3>Stocks critiques</h3><a href="{{ route('intrants.index', ['critique' => 1]) }}">Voir les stocks</a></div>
                @if ($critiques->isEmpty())
                    <div class="pad muted">Aucun stock critique.</div>
                @else
                    <div class="rows">
                        @foreach ($critiques as $intrant)
                            <div>
                                <a class="lk" href="{{ route('intrants.show', $intrant) }}">{{ $intrant->nom }}</a>
                                <span>{{ \App\Models\Intrant::formater($intrant->stock_actuel) }} {{ $intrant->unite }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="ch"><h3>Dernières distributions</h3><a href="{{ route('distributions.index') }}">Tout voir</a></div>
                @if ($distributions->isEmpty())
                    <div class="pad muted">Aucune distribution.</div>
                @else
                    <div class="rows">
                        @foreach ($distributions as $distribution)
                            <div>
                                <span><b>{{ $distribution->bande->code }}</b> <span class="muted">{{ $distribution->intrant->nom }}</span></span>
                                <span>{{ \App\Models\Intrant::formater($distribution->quantite) }} {{ $distribution->intrant->unite }}, {{ $distribution->date_distribution->format('d/m') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
