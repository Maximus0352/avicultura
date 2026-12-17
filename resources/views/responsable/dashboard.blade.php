@extends('layouts.app')

@section('titre', 'Tableau de bord - Avicultura')

@php
    $montant = fn ($valeur) => number_format($valeur, 2, ',', ' ');
    $court = function ($valeur) {
        if ($valeur >= 1000000) {
            return rtrim(rtrim(number_format($valeur / 1000000, 1, ',', ' '), '0'), ',') . ' M';
        }
        if ($valeur >= 1000) {
            return rtrim(rtrim(number_format($valeur / 1000, 1, ',', ' '), '0'), ',') . ' k';
        }

        return number_format($valeur, 0, ',', ' ');
    };

    // Échelle du graphique : trois graduations « rondes » au-dessus de la plus grande valeur.
    $graphique = $stats['graphique'];
    $pointe = max(array_merge([1], $graphique['recettes'], $graphique['depenses']));
    $pas = 10 ** max(0, (int) floor(log10($pointe / 3)));
    $maximum = 3 * $pas * max(1, (int) ceil($pointe / 3 / $pas));
    $semaines = count($graphique['labels']);
    $totalCauses = $causes->sum();
@endphp

@section('contenu')
<x-entete :titre="'Bonjour ' . auth()->user()->nom"
          :sous-titre="ucfirst(now()->locale('fr')->isoFormat('dddd D MMMM YYYY')) . (auth()->user()->exploitation ? ', ' . auth()->user()->exploitation->nom : '')">
    <a class="btn pr" href="{{ route('mortalites.create') }}"><x-icone nom="pulse" :taille="16" />Enregistrer une mortalité</a>
    <a class="btn" href="{{ route('pesees.create') }}"><x-icone nom="scale" :taille="16" />Nouvelle pesée</a>
    <a class="btn" href="{{ route('distributions.create') }}"><x-icone nom="wheat" :taille="16" />Distribution</a>
</x-entete>

<div class="dash">
    <div class="kpis" style="--n:6;--nt:6">
        @foreach ([
            ['Effectif vivant', number_format($stats['effectif_vivant'], 0, ',', ' '), 'layers'],
            ['Taux de mortalité', number_format($stats['taux_mortalite'], 2, ',', ' ') . ' %', 'pulse'],
            ["Taux d'occupation", number_format($stats['taux_occupation'], 1, ',', ' ') . ' %', 'coop'],
            ['Bandes en cours', $stats['bandes_en_cours'], 'clip'],
            ['Bandes terminées', $stats['bandes_terminees'], 'ok'],
            ['Poulaillers', $stats['poulaillers'], 'home'],
        ] as [$libelle, $valeur, $icone])
            <div class="kpi"><span><x-icone :nom="$icone" :taille="15" />{{ $libelle }}</span><strong>{{ $valeur }}</strong></div>
        @endforeach
    </div>

    <div class="c2">
        <div class="stack">
            <div class="card">
                <div class="ch"><h3>Bandes en cours</h3><a href="{{ route('bandes.index') }}">Toutes les bandes</a></div>
                @if ($bandes->isEmpty())
                    <x-vide message="Aucune bande en cours." icone="layers" />
                @else
                    <x-bandes-en-cours :bandes="$bandes" />
                @endif
            </div>

            <div class="card">
                <div class="ch"><h3>Finances</h3><a href="{{ route('finances.index', ['du' => $du, 'au' => $au]) }}">Détail</a></div>
                <x-filtres :action="route('dashboard')" :conserves="[]">
                    <x-periode :du="$du" :au="$au" />
                </x-filtres>
                <div class="fin3">
                    <div><span><i style="background:var(--chart-1)"></i>Recettes</span><strong>{{ $montant($stats['finances']['recettes']) }} <small>Ar</small></strong></div>
                    <div><span><i style="background:var(--chart-2)"></i>Dépenses</span><strong>{{ $montant($stats['finances']['depenses']) }} <small>Ar</small></strong></div>
                    <div><span>Solde</span><strong style="color:var({{ $stats['finances']['solde'] < 0 ? '--danger' : '--accent' }})">{{ $stats['finances']['solde'] > 0 ? '+' : '' }}{{ $montant($stats['finances']['solde']) }} <small>Ar</small></strong></div>
                </div>
                @if ($semaines)
                    <div class="bars" style="--w:{{ $semaines }}" role="img" aria-label="Recettes et dépenses par semaine">
                        <div class="plot">
                            @foreach ([0, 1, 2, 3] as $graduation)
                                <span class="y" style="bottom:{{ round($graduation / 3 * 100, 2) }}%">{{ $court($maximum * $graduation / 3) }}</span>
                            @endforeach
                            @foreach ($graphique['labels'] as $i => $semaine)
                                <div class="wk">
                                    <i style="height:{{ round($graphique['recettes'][$i] / $maximum * 100, 2) }}%;background:var(--chart-1)"></i>
                                    <i style="height:{{ round($graphique['depenses'][$i] / $maximum * 100, 2) }}%;background:var(--chart-2)"></i>
                                    <div class="tip"><b>Semaine du {{ $semaine }}</b><br>Recettes : {{ $montant($graphique['recettes'][$i]) }} Ar<br>Dépenses : {{ $montant($graphique['depenses'][$i]) }} Ar</div>
                                </div>
                            @endforeach
                        </div>
                        <div class="x">
                            @foreach ($graphique['labels'] as $semaine)
                                <span>{{ $semaine }}</span>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="pad muted">Aucune opération sur la période.</div>
                @endif
            </div>
        </div>

        <div class="stack">
            <div class="card">
                <div class="ch">
                    <h3>À traiter</h3>
                    <a href="{{ route('alertes.index', ['statut' => 'actives']) }}">{{ $stats['alertes_actives'] }} {{ $stats['alertes_actives'] > 1 ? 'alertes actives' : 'alerte active' }}</a>
                </div>
                <div class="rows" style="border-bottom:1px solid var(--border)">
                    <div>
                        <a class="lk" href="{{ route('intrants.index', ['critique' => 1]) }}">Stocks critiques</a>
                        <b>{{ $stats['stocks_critiques'] }}</b>
                    </div>
                </div>
                @php $enRetard = $bandes->filter(fn ($bande) => $bande->date_fin_prevue->lt(today())); @endphp
                @if ($alertes->isEmpty() && $enRetard->isEmpty())
                    <div class="pad muted">Rien à traiter pour le moment.</div>
                @else
                    <div class="todo">
                        @foreach ($alertes as $alerte)
                            <div>
                                <span class="g"><x-icone nom="warn" /></span>
                                <div class="x"><b>{{ $alerte->intrant?->nom ?? 'Alerte de stock' }}</b><small>{{ $alerte->message }}</small></div>
                                @if ($alerte->intrant)
                                    <a class="btn sm" href="{{ route('intrants.show', $alerte->intrant) }}">Voir</a>
                                @endif
                            </div>
                        @endforeach
                        @foreach ($enRetard as $bande)
                            <div>
                                <span class="g wa"><x-icone nom="info" /></span>
                                <div class="x"><b>Bande {{ $bande->code }}</b><small>Fin prévue dépassée ({{ $bande->date_fin_prevue->format('d/m/Y') }})</small></div>
                                <a class="btn sm" href="{{ route('bandes.show', $bande) }}">Voir</a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="ch"><h3>Causes de mortalité</h3><span class="muted">Sur la période</span></div>
                @if ($totalCauses > 0)
                    <div class="causes">
                        @foreach ($causes as $motif => $total)
                            <div>
                                <span>{{ \App\Models\Mortalite::MOTIFS[$motif] ?? $motif }}</span>
                                <span class="meter"><i style="width:{{ round($total / $totalCauses * 100, 1) }}%"></i></span>
                                <b>{{ (int) round($total / $totalCauses * 100) }} %</b>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="pad muted">Aucune mortalité sur la période.</div>
                @endif
            </div>

            <div class="card">
                <div class="ch"><h3>Activités récentes</h3><a href="{{ route('activites.index') }}">Tout voir</a></div>
                @if ($activites->isEmpty())
                    <div class="pad muted">Aucune activité.</div>
                @else
                    <div class="rows">
                        @foreach ($activites as $activite)
                            <div>
                                <span><b>{{ \App\Models\Activite::TYPES[$activite->type] }}</b> <span class="muted">{{ $activite->bande->code }}</span></span>
                                <span class="muted">{{ $activite->date_activite->format('d/m/Y') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
