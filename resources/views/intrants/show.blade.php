@extends('layouts.app')

@section('titre', $intrant->nom . ' - Avicultura')

@php
    $types = auth()->user()->estResponsable()
        ? ['entree' => 'Entrée', 'sortie' => 'Sortie', 'ajustement_hausse' => 'Ajustement : augmentation', 'ajustement_baisse' => 'Ajustement : diminution']
        : ['sortie' => 'Sortie'];
    $stock = (float) $intrant->stock_actuel;
    $seuil = (float) $intrant->seuil_critique;
    $echelle = max($stock, $seuil * 2, 1);
@endphp

@section('fil', $intrant->nom)

@section('contenu')
<x-entete :titre="$intrant->nom">
    <x-slot:badges>
        <x-badge :ton="$intrant->actif ? 'ok' : ''">{{ $intrant->actif ? 'Actif' : 'Inactif' }}</x-badge>
        @if ($intrant->estCritique())
            <x-badge ton="ko">Critique</x-badge>
        @endif
    </x-slot:badges>
    <a href="{{ route('intrants.index') }}" class="btn">Retour à la liste</a>
    @can('update', $intrant)
        <a href="{{ route('intrants.edit', $intrant) }}" class="btn">Modifier</a>
    @endcan
</x-entete>

@error('intrant_id')
    <div class="note ko" style="margin-bottom:14px"><x-icone nom="warn" /><span>{{ $message }}</span></div>
@enderror

<div class="stack">
    <div class="c2">
        <div class="card">
            <div class="ch"><h3>Niveau de stock</h3></div>
            <div class="stockv">
                <div>
                    <div class="big">
                        <strong @unless ($intrant->estCritique()) style="color:var(--text)" @endunless>{{ \App\Models\Intrant::formater($stock) }}</strong>
                        <span class="muted">{{ $intrant->unite }} en stock</span>
                    </div>
                    <div class="meter {{ $intrant->estCritique() ? 'ko' : '' }}" style="margin-top:12px;height:8px">
                        <i style="width:{{ min(100, round($stock / $echelle * 100, 1)) }}%"></i>
                        <s style="left:{{ min(100, round($seuil / $echelle * 100, 1)) }}%"></s>
                    </div>
                </div>
            </div>
            <dl class="kv">
                <dt>Catégorie</dt><dd>{{ \App\Models\Intrant::CATEGORIES[$intrant->categorie] }}</dd>
                <dt>Seuil critique</dt><dd>{{ \App\Models\Intrant::formater($seuil) }} {{ $intrant->unite }}</dd>
                <dt>Prix unitaire</dt><dd>{{ \App\Models\Intrant::formater($intrant->prix_unitaire, 2) }} Ar</dd>
            </dl>
        </div>

        @can('mouvementer', $intrant)
            <div class="card">
                <div class="ch"><h3>Enregistrer un mouvement</h3></div>
                @if (! $intrant->actif)
                    <div class="pad muted">Cet intrant est inactif : aucun mouvement n'est possible.</div>
                @else
                    <form class="pad" method="POST" action="{{ route('intrants.mouvements.store', $intrant) }}" novalidate style="display:grid;gap:14px">
                        @csrf
                        <x-champ nom="type" label="Type" type="select" :options="$types" :valeur="array_key_first($types)" />
                        <x-champ nom="quantite" label="Quantité" type="number" step="0.001" min="0.001" :unite="$intrant->unite" />
                        <x-champ nom="motif" label="Motif (obligatoire pour un ajustement)" maxlength="255" />
                        <button type="submit" class="btn pr">Enregistrer le mouvement</button>
                    </form>
                @endif
            </div>
        @endcan
    </div>

    <div class="card">
        <div class="ch"><h3>Historique des mouvements</h3></div>
        <x-filtres :action="route('intrants.show', $intrant)" :actifs="['type']">
            <x-liste nom="type" vide="Tous les types" :options="\App\Models\MouvementStock::TYPES" />
        </x-filtres>
        @if ($mouvements->isEmpty())
            <x-vide message="Aucun mouvement enregistré." icone="box" />
        @else
            <table class="t rs">
                <thead><tr><th>Date</th><th>Type</th><th class="r">Quantité</th><th>Motif</th><th>Par</th></tr></thead>
                <tbody>
                    @foreach ($mouvements as $mouvement)
                        <tr>
                            <td>{{ $mouvement->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ \App\Models\MouvementStock::TYPES[$mouvement->type] }}</td>
                            <td class="r">{{ $mouvement->estEntrant() ? '+' : '−' }}{{ \App\Models\Intrant::formater($mouvement->quantite) }} {{ $intrant->unite }}</td>
                            <td>{{ $mouvement->motif ?? '-' }}</td>
                            <td>{{ $mouvement->user->nom }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        {{ $mouvements->links() }}
    </div>
</div>
@endsection
