@extends('layouts.app')

@section('titre', 'Pesées - Avicultura')

@section('contenu')
<x-entete titre="Pesées" sous-titre="Le poids moyen relevé sur un échantillon de sujets.">
    @can('create', \App\Models\Pesee::class)
        <a href="{{ route('pesees.create') }}" class="btn pr"><x-icone nom="plus" :taille="16" />Enregistrer une pesée</a>
    @endcan
</x-entete>

@if ($errors->any())
    <div class="note ko" style="margin-bottom:14px"><x-icone nom="warn" /><span>{{ $errors->first() }}</span></div>
@endif

<div class="card">
    <x-filtres :action="route('pesees.index')" :actifs="['bande', 'du', 'au']">
        <x-liste nom="bande" vide="Toutes les bandes" :options="$bandes->pluck('code', 'id')->all()" />
        <x-periode />
    </x-filtres>

    @if ($pesees->isEmpty())
        <x-vide message="Aucune pesée trouvée." icone="scale" :lien="route('pesees.create')" libelle="Enregistrer une pesée" />
    @else
        <table class="t rs">
            <thead>
                <tr><th><x-tri colonne="date_pesee" defaut="date_pesee">Date</x-tri></th><th>Bande</th><th class="r"><x-tri colonne="nombre_sujets" defaut="date_pesee">Sujets pesés</x-tri></th><th class="r"><x-tri colonne="poids_moyen" defaut="date_pesee">Poids moyen</x-tri></th><th>Saisi par</th><th><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody>
                @foreach ($pesees as $pesee)
                    <tr>
                    <td>{{ $pesee->date_pesee->format('d/m/Y') }}</td>
                    <td>{{ $pesee->bande->code }}</td>
                    <td class="r">{{ number_format($pesee->nombre_sujets, 0, ',', ' ') }}</td>
                    <td class="r">{{ number_format($pesee->poids_moyen, 3, ',', ' ') }} kg</td>
                    <td>{{ $pesee->user->nom }}</td>
                    <td class="act">
                            @can('update', $pesee)
                                <a href="{{ route('pesees.edit', $pesee) }}" class="btn sm gh">Corriger</a>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
    {{ $pesees->links() }}
</div>
@endsection
