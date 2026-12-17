@extends('layouts.app')

@section('titre', 'Ventes - Avicultura')

@section('contenu')
<x-entete titre="Ventes" sous-titre="Les sujets vendus et le montant encaissé.">
    @can('create', \App\Models\Vente::class)
        <a href="{{ route('ventes.create') }}" class="btn pr"><x-icone nom="plus" :taille="16" />Enregistrer une vente</a>
    @endcan
</x-entete>

@if ($errors->any())
    <div class="note ko" style="margin-bottom:14px"><x-icone nom="warn" /><span>{{ $errors->first() }}</span></div>
@endif

<div class="card">
    <x-filtres :action="route('ventes.index')" :actifs="['bande', 'du', 'au']">
        <x-liste nom="bande" vide="Toutes les bandes" :options="$bandes->pluck('code', 'id')->all()" />
        <x-periode />
    </x-filtres>
    <div class="pad" style="border-bottom:1px solid var(--border)">Total des ventes : <strong class="num">{{ number_format($total, 2, ',', ' ') }} Ar</strong></div>

    @if ($ventes->isEmpty())
        <x-vide message="Aucune vente trouvée." icone="cart" :lien="route('ventes.create')" libelle="Enregistrer une vente" />
    @else
        <table class="t rs">
            <thead>
                <tr>
                    <th><x-tri colonne="date_vente" defaut="date_vente">Date</x-tri></th>
                    <th>Bande</th>
                    <th class="r"><x-tri colonne="nombre_sujets" defaut="date_vente">Sujets</x-tri></th>
                    <th class="r"><x-tri colonne="montant_total" defaut="date_vente">Montant</x-tri></th>
                    <th>Saisi par</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($ventes as $vente)
                    <tr>
                        <td>{{ $vente->date_vente->format('d/m/Y') }}</td>
                        <td>{{ $vente->bande->code }}</td>
                        <td class="r">{{ number_format($vente->nombre_sujets, 0, ',', ' ') }}</td>
                        <td class="r">{{ number_format($vente->montant_total, 2, ',', ' ') }} Ar</td>
                        <td>{{ $vente->user->nom }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
    {{ $ventes->links() }}
</div>
@endsection
