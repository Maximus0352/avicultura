@extends('layouts.app')

@section('titre', 'Finances - Avicultura')

@php
    $toutes = \App\Models\OperationFinanciere::CATEGORIES_DEPENSE + \App\Models\OperationFinanciere::CATEGORIES_RECETTE;
    $montant = fn ($valeur) => number_format($valeur, 2, ',', ' ');
@endphp

@section('contenu')
<x-entete titre="Finances" sous-titre="Recettes et dépenses de l'exploitation.">
    @can('create', \App\Models\OperationFinanciere::class)
        <a href="{{ route('finances.create') }}" class="btn pr"><x-icone nom="plus" :taille="16" />Enregistrer une opération</a>
    @endcan
</x-entete>

@if ($errors->any())
    <div class="note ko" style="margin-bottom:14px"><x-icone nom="warn" /><span>{{ $errors->first() }}</span></div>
@endif

<div class="card" style="margin-bottom:16px">
    <div class="fin3" style="border-bottom:0">
        <div><span><i style="background:var(--chart-1)"></i>Recettes</span><strong>{{ $montant($totaux['recettes']) }} <small>Ar</small></strong></div>
        <div><span><i style="background:var(--chart-2)"></i>Dépenses</span><strong>{{ $montant($totaux['depenses']) }} <small>Ar</small></strong></div>
        <div><span>Solde</span><strong @if ($totaux['solde'] < 0) style="color:var(--danger)" @endif>{{ $montant($totaux['solde']) }} <small>Ar</small></strong></div>
    </div>
</div>

<x-onglets parametre="type" :courant="request('type', '')" :onglets="[
    ['', 'Toutes', array_sum($compteurs)],
    ['recette', 'Recettes', $compteurs['recette'] ?? 0],
    ['depense', 'Dépenses', $compteurs['depense'] ?? 0],
]" />

<div class="card">
    <x-filtres :action="route('finances.index')" :actifs="['type', 'categorie', 'bande', 'du', 'au']" :conserves="['tri', 'sens', 'type']">
        <x-liste nom="categorie" vide="Toutes catégories" :options="$toutes" />
        <x-liste nom="bande" vide="Toutes les bandes" :options="$bandes->pluck('code', 'id')->all()" />
        <x-periode :du="$du" :au="$au" />
    </x-filtres>

    @if ($operations->isEmpty())
        <x-vide message="Aucune opération trouvée." icone="wallet" :lien="route('finances.create')" libelle="Enregistrer une opération" />
    @else
        <table class="t rs">
            <thead>
                <tr>
                    <th><x-tri colonne="date_operation" defaut="date_operation">Date</x-tri></th>
                    <th>Type</th>
                    <th><x-tri colonne="categorie" defaut="date_operation">Catégorie</x-tri></th>
                    <th>Bande</th>
                    <th class="r"><x-tri colonne="montant" defaut="date_operation">Montant</x-tri></th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($operations as $operation)
                    <tr>
                        <td>{{ $operation->date_operation->format('d/m/Y') }}</td>
                        <td><x-badge :ton="$operation->type === 'recette' ? 'ok' : 'wa'">{{ $operation->type === 'recette' ? 'Recette' : 'Dépense' }}</x-badge></td>
                        <td>{{ $toutes[$operation->categorie] }}</td>
                        <td>{{ $operation->bande?->code ?? '-' }}</td>
                        <td class="r">{{ $montant($operation->montant) }} Ar</td>
                        <td>{{ \Illuminate\Support\Str::limit($operation->description, 50) ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
    {{ $operations->links() }}
</div>
@endsection
