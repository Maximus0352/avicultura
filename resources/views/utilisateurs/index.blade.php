@extends('layouts.app')

@section('titre', 'Utilisateurs - Avicultura')

@php $estAdmin = auth()->user()->estAdmin(); @endphp

@section('contenu')
<x-entete titre="Utilisateurs" sous-titre="Les comptes qui ont accès à Avicultura.">
    <a href="{{ route('utilisateurs.create') }}" class="btn pr"><x-icone nom="plus" :taille="16" />{{ $estAdmin ? 'Nouveau responsable' : 'Nouvel agent' }}</a>
</x-entete>

<div class="card">
    <x-filtres :action="route('utilisateurs.index')" :actifs="['q', 'actif']">
        <x-recherche invite="Nom ou e-mail" />
        <x-liste nom="actif" vide="Tous les comptes" :options="['1' => 'Actifs', '0' => 'Désactivés']" />
    </x-filtres>

    @if ($utilisateurs->isEmpty())
        <x-vide message="Aucun utilisateur trouvé." icone="users" :lien="route('utilisateurs.create')" libelle="Nouvel utilisateur" />
    @else
        <table class="t rs">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>E-mail</th>
                    @if ($estAdmin)<th>Exploitation</th>@endif
                    <th>Rôle</th>
                    <th>Statut</th>
                    <th><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($utilisateurs as $utilisateur)
                    <tr>
                        <td class="first"><span class="person"><x-avatar :user="$utilisateur" />{{ $utilisateur->nom }}</span></td>
                        <td>{{ $utilisateur->email }}</td>
                        @if ($estAdmin)<td>{{ $utilisateur->exploitation?->nom ?? '—' }}</td>@endif
                        <td>{{ $utilisateur->libelleRole() }}</td>
                        <td><x-badge :ton="$utilisateur->actif ? 'ok' : 'ko'">{{ $utilisateur->actif ? 'Actif' : 'Désactivé' }}</x-badge></td>
                        <td class="act">
                            <div class="acts-ligne">
                                @can('update', $utilisateur)
                                    <a href="{{ route('utilisateurs.edit', $utilisateur) }}" class="btn sm gh">Modifier</a>
                                @endcan
                                @can('changerStatut', $utilisateur)
                                    <x-bascule :action="route('utilisateurs.statut', $utilisateur)" :id="'menu-usr-' . $utilisateur->id" :nom="$utilisateur->nom" :actif="$utilisateur->actif" />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
    {{ $utilisateurs->links() }}
</div>
@endsection
