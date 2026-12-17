@extends('layouts.app')

@section('titre', 'Activités - Avicultura')

@section('contenu')
<x-entete titre="Activités" sous-titre="Vaccinations, traitements, nettoyages et entretien.">
    @can('create', \App\Models\Activite::class)
        <a href="{{ route('activites.create') }}" class="btn pr"><x-icone nom="plus" :taille="16" />Enregistrer une activité</a>
    @endcan
</x-entete>

@if ($errors->any())
    <div class="note ko" style="margin-bottom:14px"><x-icone nom="warn" /><span>{{ $errors->first() }}</span></div>
@endif

<div class="card">
    <x-filtres :action="route('activites.index')" :actifs="['bande', 'type', 'du', 'au']">
        <x-liste nom="bande" vide="Toutes les bandes" :options="$bandes->pluck('code', 'id')->all()" />
        <x-liste nom="type" vide="Tous les types" :options="\App\Models\Activite::TYPES" />
        <x-periode />
    </x-filtres>

    @if ($activites->isEmpty())
        <x-vide message="Aucune activité trouvée." icone="clip" :lien="route('activites.create')" libelle="Enregistrer une activité" />
    @else
        <table class="t rs">
            <thead>
                <tr><th><x-tri colonne="date_activite" defaut="date_activite">Date</x-tri></th><th>Bande</th><th><x-tri colonne="type" defaut="date_activite">Type</x-tri></th><th>Description</th><th>Saisi par</th><th><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody>
                @foreach ($activites as $activite)
                    <tr>
                    <td>{{ $activite->date_activite->format('d/m/Y') }}</td>
                    <td>{{ $activite->bande->code }}</td>
                    <td>{{ \App\Models\Activite::TYPES[$activite->type] }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($activite->description, 70) }}</td>
                    <td>{{ $activite->user->nom }}</td>
                    <td class="act">
                            @can('update', $activite)
                                <a href="{{ route('activites.edit', $activite) }}" class="btn sm gh">Modifier</a>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
    {{ $activites->links() }}
</div>
@endsection
