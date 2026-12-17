@extends('layouts.app')

@section('titre', 'Bandes d\'élevage - Avicultura')

@section('contenu')
<x-entete titre="Bandes d'élevage" sous-titre="Du démarrage à la vente, bande par bande.">
    @can('create', \App\Models\BandeElevage::class)
        <a href="{{ route('bandes.create') }}" class="btn pr"><x-icone nom="plus" :taille="16" />Nouvelle bande</a>
    @endcan
</x-entete>

<x-onglets parametre="statut" :courant="request('statut', '')" :onglets="[
    ['', 'Toutes', array_sum($compteurs)],
    ['en_cours', 'En cours', $compteurs['en_cours'] ?? 0],
    ['planifiee', 'Planifiées', $compteurs['planifiee'] ?? 0],
    ['terminee', 'Terminées', $compteurs['terminee'] ?? 0],
    ['annulee', 'Annulées', $compteurs['annulee'] ?? 0],
]" />

<div class="card">
    <x-filtres :action="route('bandes.index')" :actifs="['q', 'statut', 'poulailler']">
        @if (is_string(request('statut')))
            <input type="hidden" name="statut" value="{{ request('statut') }}">
        @endif
        <x-recherche invite="Rechercher par code" />
        <x-liste nom="poulailler" vide="Tous les poulaillers" :options="$poulaillers->pluck('code', 'id')->all()" />
    </x-filtres>

    @if ($bandes->isEmpty())
        @can('create', \App\Models\BandeElevage::class)
            <x-vide message="Aucune bande trouvée." icone="layers" :lien="route('bandes.create')" libelle="Nouvelle bande" />
        @else
            <x-vide message="Aucune bande trouvée." icone="layers" />
        @endcan
    @else
        <table class="t rs">
            <thead>
                <tr>
                    <th><x-tri colonne="code" defaut="date_debut">Code</x-tri></th>
                    <th>Poulailler</th>
                    <th>Production</th>
                    <th><x-tri colonne="date_debut" defaut="date_debut">Début</x-tri></th>
                    <th><x-tri colonne="date_fin_prevue" defaut="date_debut">Fin prévue</x-tri></th>
                    <th class="r"><x-tri colonne="effectif_initial" defaut="date_debut">Vivants / initial</x-tri></th>
                    <th><x-tri colonne="statut" defaut="date_debut">Statut</x-tri></th>
                    <th><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bandes as $bande)
                    <tr>
                        <td>{{ $bande->code }}</td>
                        <td>{{ $bande->poulailler->code }}</td>
                        <td>{{ $bande->production->nom }}</td>
                        <td>{{ $bande->date_debut->format('d/m/Y') }}</td>
                        <td>{{ $bande->date_fin_prevue->format('d/m/Y') }}</td>
                        <td class="r">{{ number_format($bande->effectif_vivant, 0, ',', ' ') }} / {{ number_format($bande->effectif_initial, 0, ',', ' ') }}</td>
                        <td><x-statut-bande :statut="$bande->statut" /></td>
                        <td class="act">
                            <div class="acts-ligne">
                                <a href="{{ route('bandes.show', $bande) }}" class="btn sm">Voir</a>
                                @can('update', $bande)
                                    <a href="{{ route('bandes.edit', $bande) }}" class="btn sm gh">Modifier</a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
    {{ $bandes->links() }}
</div>
@endsection
