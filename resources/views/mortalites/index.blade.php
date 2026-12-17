@extends('layouts.app')

@section('titre', 'Mortalités - Avicultura')

@section('contenu')
<x-entete titre="Mortalités" sous-titre="Les pertes déclarées, par bande et par motif.">
    @can('create', \App\Models\Mortalite::class)
        <a href="{{ route('mortalites.create') }}" class="btn pr"><x-icone nom="plus" :taille="16" />Enregistrer une mortalité</a>
    @endcan
</x-entete>

@if ($errors->any())
    <div class="note ko" style="margin-bottom:14px"><x-icone nom="warn" /><span>{{ $errors->first() }}</span></div>
@endif

<div class="card">
    <x-filtres :action="route('mortalites.index')" :actifs="['bande', 'motif', 'du', 'au']">
        <x-liste nom="bande" vide="Toutes les bandes" :options="$bandes->pluck('code', 'id')->all()" />
        <x-liste nom="motif" vide="Tous les motifs" :options="\App\Models\Mortalite::MOTIFS" />
        <x-periode />
    </x-filtres>

    @if ($mortalites->isEmpty())
        <x-vide message="Aucune mortalité trouvée." icone="pulse" :lien="route('mortalites.create')" libelle="Enregistrer une mortalité" />
    @else
        <table class="t rs">
            <thead>
                <tr><th><x-tri colonne="date_mortalite" defaut="date_mortalite">Date</x-tri></th><th>Bande</th><th class="r"><x-tri colonne="quantite" defaut="date_mortalite">Quantité</x-tri></th><th><x-tri colonne="motif" defaut="date_mortalite">Motif</x-tri></th><th>Saisi par</th><th><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody>
                @foreach ($mortalites as $mortalite)
                    <tr>
                    <td>{{ $mortalite->date_mortalite->format('d/m/Y') }}</td>
                    <td>{{ $mortalite->bande->code }}</td>
                    <td class="r">{{ number_format($mortalite->quantite, 0, ',', ' ') }}</td>
                    <td>{{ \App\Models\Mortalite::MOTIFS[$mortalite->motif] }}</td>
                    <td>{{ $mortalite->user->nom }}</td>
                    <td class="act">
                            @can('update', $mortalite)
                                <a href="{{ route('mortalites.edit', $mortalite) }}" class="btn sm gh">Corriger</a>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
    {{ $mortalites->links() }}
</div>
@endsection
