@extends('layouts.app')

@section('titre', 'Enregistrer une opération - Avicultura')

@section('fil', 'Nouvelle opération')

@section('contenu')
<x-entete titre="Enregistrer une opération financière" />
<form class="card form" method="POST" action="{{ route('finances.store') }}" novalidate>
    @csrf
    <x-erreurs />
    <x-section titre="Opération" aide="Nature et montant.">
        <x-champ nom="type" label="Type" type="select" :options="['depense' => 'Dépense', 'recette' => 'Recette (catégorie « autre »)']" valeur="depense"
                 data-categories="{{ json_encode(['depense' => \App\Models\OperationFinanciere::CATEGORIES_DEPENSE, 'recette' => ['autre' => 'Autre']]) }}" data-cible="categorie" />
        <x-champ nom="categorie" label="Catégorie" type="select" :valeur="'aliment'"
                 :options="old('type') === 'recette' ? ['autre' => 'Autre'] : \App\Models\OperationFinanciere::CATEGORIES_DEPENSE" />
        <x-champ nom="montant" label="Montant" type="number" step="0.01" min="0.01" unite="Ar" />
        <x-champ nom="date_operation" label="Date" type="date" :max="now()->toDateString()" :valeur="now()->toDateString()" />
    </x-section>
    <x-section titre="Rattachement" aide="À quoi imputer cette opération.">
        <x-champ nom="bande_id" label="Bande" type="select" vide="Exploitation entière" :options="$bandes->pluck('code', 'id')->all()" facultatif large />
        <x-champ nom="activite_id" label="Activité liée" type="select" vide="Aucune" facultatif=", impose sa bande" large
                 :options="$activites->mapWithKeys(fn ($a) => [$a->id => $a->date_activite->format('d/m/Y') . ' - ' . \App\Models\Activite::TYPES[$a->type] . ' (' . $a->bande->code . ')'])->all()" />
        <x-champ nom="description" label="Description" type="textarea" rows="3" facultatif />
    </x-section>
    <x-pied :retour="route('finances.index')" libelle="Enregistrer" />
</form>
@endsection
