@extends('layouts.app')

@section('titre', 'Productions - Avicultura')

@section('contenu')
<x-entete titre="Productions" sous-titre="Les types de production proposés à la création d'une bande.">
    <a href="{{ route('productions.create') }}" class="btn pr"><x-icone nom="plus" :taille="16" />Nouvelle production</a>
</x-entete>

<div class="card">
    <x-filtres :action="route('productions.index')" :actifs="['q']">
        <x-recherche invite="Rechercher par nom" />
    </x-filtres>

    @if ($productions->isEmpty())
        <x-vide message="Aucune production trouvée." icone="tag" :lien="route('productions.create')" libelle="Nouvelle production" />
    @else
        <table class="t rs">
            <thead><tr><th>Nom</th><th>Description</th><th>Unité</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @foreach ($productions as $production)
                    <tr>
                        <td class="first">{{ $production->nom }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($production->description, 60) ?: '—' }}</td>
                        <td>{{ ucfirst($production->unite_production) }}</td>
                        <td class="act"><a href="{{ route('productions.edit', $production) }}" class="btn sm gh">Modifier</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
    {{ $productions->links() }}
</div>
@endsection
