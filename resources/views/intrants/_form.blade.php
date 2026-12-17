@php
    $edition = isset($intrant);
    $verrouille = $verrouille ?? false;
@endphp

<x-section titre="Intrant" aide="Ce que vous stockez.">
    <x-champ nom="nom" label="Nom de l'intrant" :valeur="$intrant->nom ?? null" large />
    @if ($edition && $verrouille)
        <dl class="kv field w" style="padding:0">
            <dt>Catégorie</dt><dd>{{ \App\Models\Intrant::CATEGORIES[$intrant->categorie] }}</dd>
            <dt>Unité</dt><dd>{{ \App\Models\Intrant::UNITES[$intrant->unite] }}</dd>
        </dl>
        <div class="field w"><small>Des mouvements existent : la catégorie et l'unité ne sont plus modifiables.</small></div>
    @else
        <x-champ nom="categorie" label="Catégorie" type="select" :options="\App\Models\Intrant::CATEGORIES" :valeur="$intrant->categorie ?? 'aliment'" />
        <x-champ nom="unite" label="Unité" type="select" :options="\App\Models\Intrant::UNITES" :valeur="$intrant->unite ?? 'kg'" />
    @endif
</x-section>
<x-section titre="Stock et prix" aide="Une alerte est créée quand le stock passe sous le seuil critique.">
    <x-champ nom="seuil_critique" label="Seuil critique" type="number" step="0.001" min="0" :valeur="$intrant->seuil_critique ?? 0" />
    <x-champ nom="prix_unitaire" label="Prix unitaire" type="number" step="0.01" min="0" unite="Ar" :valeur="$intrant->prix_unitaire ?? 0" />
    @unless ($edition)
        <x-champ nom="stock_initial" label="Stock initial" type="number" step="0.001" min="0" facultatif large />
    @endunless
</x-section>
