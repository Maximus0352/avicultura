@extends('layouts.app')

@section('titre', 'Bande ' . $bande->code . ' - Avicultura')

@php
    $age = $bande->ageEnJours();
    $duree = max(1, $bande->dureeEnJours());
    $avancement = min(100, (int) round($age / $duree * 100));
    $reste = $duree - $age;
    $kg = fn ($valeur) => number_format($valeur, 3, ',', ' ') . ' kg';
@endphp

@section('fil', $bande->code)

@section('contenu')
<x-entete :titre="'Bande ' . $bande->code" :sous-titre="$bande->poulailler->code . ' - ' . $bande->poulailler->nom . ', ' . $bande->production->nom">
    <x-slot:badges><x-statut-bande :statut="$bande->statut" /></x-slot:badges>
    @can('update', $bande)
        <a href="{{ route('bandes.edit', $bande) }}" class="btn">Modifier</a>
    @endcan
</x-entete>

<div class="c2">
    <div class="stack">
        <div class="card cycle">
            @if ($bande->statut === 'planifiee')
                <div class="l"><strong>Cycle de {{ $duree }} jours</strong><span class="muted">Démarrage prévu le {{ $bande->date_debut->format('d/m/Y') }}</span></div>
                <div class="meter"><i style="width:0%"></i></div>
            @elseif ($bande->statut === 'en_cours')
                <div class="l">
                    <strong>Jour {{ $age }} sur {{ $duree }}</strong>
                    <span class="muted">{{ $reste >= 0 ? $reste . ' jours restants' : 'Fin prévue dépassée de ' . abs($reste) . ' jours' }}</span>
                </div>
                <div class="meter"><i style="width:{{ $avancement }}%"></i></div>
            @else
                <div class="l">
                    <strong>{{ $bande->statut === 'annulee' ? 'Bande annulée' : 'Cycle terminé' }}</strong>
                    @if ($bande->date_fin_reelle)
                        <span class="muted">{{ $age }} jours d'élevage</span>
                    @endif
                </div>
                <div class="meter"><i style="width:{{ $bande->statut === 'terminee' ? 100 : 0 }}%"></i></div>
            @endif
            <div class="d">
                <span>Début {{ $bande->date_debut->format('d/m/Y') }}</span>
                <span>{{ $bande->date_fin_reelle ? 'Fin réelle ' . $bande->date_fin_reelle->format('d/m/Y') : 'Fin prévue ' . $bande->date_fin_prevue->format('d/m/Y') }}</span>
            </div>
        </div>

        @if ($prediction)
            <div class="card">
                <div class="ch">
                    <h3>Poids moyen : réel et prévu</h3>
                    <span class="legend"><span><i class="dot"></i>Réel</span><span><i class="dash-l"></i>Prévu</span></span>
                </div>
                <div class="growth">
                    @if ($prediction['retard'])
                        <div class="note wa"><x-icone nom="warn" /><span>Croissance en retard sur le modèle : la dernière pesée est inférieure de plus de 10 % au poids prévu.</span></div>
                    @endif
                    @if ($prediction['futur'])
                        <div class="facts">
                            <div><span>Poids attendu aujourd'hui (jour {{ $prediction['futur']['age'] }})</span><b>{{ $kg($prediction['futur']['maintenant']) }}</b></div>
                            @if ($prediction['futur']['dans_7_jours'] !== null)
                                <div><span>Dans 7 jours</span><b>{{ $kg($prediction['futur']['dans_7_jours']) }}</b></div>
                            @endif
                        </div>
                    @endif
                    <div class="gchart"
                         data-courbe="{{ json_encode(['ages' => $prediction['courbe']['ages'], 'poids' => $prediction['courbe']['poids']]) }}"
                         data-reels="{{ collect($prediction['lignes'])->map(fn ($ligne) => ['age' => $ligne['age'], 'reel' => $ligne['reel'], 'predit' => $ligne['predit']])->values()->toJson() }}"></div>
                </div>
                @if (count($prediction['lignes']) === 0)
                    <div class="pad muted">Aucune pesée enregistrée.</div>
                @else
                    <table class="t rs">
                        <thead><tr><th>Date</th><th>Âge (jours)</th><th class="r">Réel</th><th class="r">Prévu</th><th class="r">Écart</th></tr></thead>
                        <tbody>
                            @foreach ($prediction['lignes'] as $ligne)
                                <tr>
                                    <td>{{ $ligne['date']->format('d/m/Y') }}</td>
                                    <td>{{ $ligne['age'] }}</td>
                                    <td class="r">{{ $kg($ligne['reel']) }}</td>
                                    <td class="r">{{ $ligne['predit'] !== null ? $kg($ligne['predit']) : '-' }}</td>
                                    <td class="r">{{ $ligne['ecart'] !== null ? number_format($ligne['ecart'], 1, ',', ' ') . ' %' : '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
                <p class="pad muted" style="font-size:12px">
                    Modèle entraîné sur données synthétiques : R² de test {{ number_format($prediction['metriques']['r2_test'], 3, ',', ' ') }},
                    erreur moyenne {{ $kg($prediction['metriques']['mae_test']) }}. Indicatif, hors plage d'âge d'entraînement : non calculé.
                </p>
            </div>
        @endif
    </div>

    <div class="stack">
        <div class="card">
            <div class="ch"><h3>Fiche de la bande</h3></div>
            <dl class="kv">
                <dt>Poulailler</dt><dd>{{ $bande->poulailler->code }} - {{ $bande->poulailler->nom }}</dd>
                <dt>Production</dt><dd>{{ $bande->production->nom }}</dd>
                <dt>Date de début</dt><dd>{{ $bande->date_debut->format('d/m/Y') }}</dd>
                <dt>Fin prévue</dt><dd>{{ $bande->date_fin_prevue->format('d/m/Y') }}</dd>
                @if ($bande->date_fin_reelle)
                    <dt>Fin réelle</dt><dd>{{ $bande->date_fin_reelle->format('d/m/Y') }}</dd>
                @endif
                <dt>Effectif initial</dt><dd class="num">{{ number_format($bande->effectif_initial, 0, ',', ' ') }}</dd>
                <dt>Effectif vivant</dt>
                <dd class="num">{{ number_format($effectifVivant, 0, ',', ' ') }}@if ($bande->effectif_initial > 0) <span class="muted">({{ (int) round($effectifVivant / $bande->effectif_initial * 100) }} %)</span>@endif</dd>
            </dl>
        </div>

        @can('changerStatut', $bande)
            @if (in_array($bande->statut, ['planifiee', 'en_cours'], true))
                <div class="card pad" style="display:grid;gap:12px">
                    @if ($bande->statut === 'planifiee')
                        <form method="POST" action="{{ route('bandes.demarrer', $bande) }}" data-confirm="Démarrer cette bande ?"
                              data-message="La bande passe en cours et les saisies de terrain deviennent possibles." data-oui="Démarrer">
                            @csrf
                            <button type="submit" class="btn pr" style="width:100%">Démarrer la bande</button>
                        </form>
                    @endif

                    @if ($bande->statut === 'en_cours')
                        <form method="POST" action="{{ route('bandes.terminer', $bande) }}" novalidate style="display:grid;gap:10px"
                              data-confirm="Terminer cette bande ?" data-message="Aucune saisie de terrain ne sera plus possible." data-oui="Terminer">
                            @csrf
                            <x-champ nom="date_fin_reelle" label="Date de fin réelle" type="date" :valeur="now()->toDateString()" />
                            <button type="submit" class="btn pr">Terminer la bande</button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('bandes.annuler', $bande) }}" data-confirm="Annuler cette bande ?"
                          data-message="Cette action est définitive." data-oui="Annuler la bande" data-non="Conserver la bande" data-danger>
                        @csrf
                        <button type="submit" class="btn dg" style="width:100%">Annuler la bande</button>
                    </form>
                </div>
            @endif
        @endcan
    </div>
</div>
@endsection
