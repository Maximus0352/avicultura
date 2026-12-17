@extends('layouts.app')

@section('titre', 'Tableau de bord - Avicultura')

@section('contenu')
<x-entete titre="Tableau de bord" sous-titre="Vue globale de la plateforme">
    <a class="btn pr" href="{{ route('exploitations.create') }}"><x-icone nom="plus" :taille="16" />Nouvelle exploitation</a>
</x-entete>

<div class="dash">
    <div class="kpis" style="--n:4;--nt:2">
        @foreach ([['Exploitations', $stats['exploitations'], 'bld'], ['Actives', $stats['actives'], 'ok'], ['Inactives', $stats['inactives'], 'info'], ['Utilisateurs', $stats['utilisateurs'], 'users']] as [$libelle, $valeur, $icone])
            <div class="kpi"><span><x-icone :nom="$icone" :taille="15" />{{ $libelle }}</span><strong>{{ number_format($valeur, 0, ',', ' ') }}</strong></div>
        @endforeach
    </div>

    <div class="card">
        <div class="ch"><h3>Exploitations récentes</h3><a href="{{ route('exploitations.index') }}">Toutes les exploitations</a></div>
        @if ($recentes->isEmpty())
            <x-vide message="Aucune exploitation" icone="bld" aide="Créez la première exploitation pour commencer." />
        @else
            <table class="t rs">
                <thead><tr><th>Nom</th><th>Localisation</th><th class="r">Capacité</th><th>Statut</th></tr></thead>
                <tbody>
                    @foreach ($recentes as $exploitation)
                        <tr>
                            <td class="first">{{ $exploitation->nom }}</td>
                            <td>{{ $exploitation->localisation }}</td>
                            <td class="r">{{ number_format($exploitation->capacite_totale, 0, ',', ' ') }}</td>
                            <td><x-badge :ton="$exploitation->estActive() ? 'ok' : ''">{{ $exploitation->estActive() ? 'Active' : 'Inactive' }}</x-badge></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
