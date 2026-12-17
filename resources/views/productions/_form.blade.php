<x-section titre="Production" aide="Un modèle de cycle d'élevage.">
    <x-champ nom="nom" label="Nom de la production" :valeur="$production->nom ?? null" />
    <x-champ nom="unite_production" label="Unité de production" type="select" :options="['sujet' => 'Sujet', 'kg' => 'Kilogramme', 'oeuf' => 'Œuf']" :valeur="$production->unite_production ?? 'sujet'" />
    <x-champ nom="description" label="Description" type="textarea" facultatif :valeur="$production->description ?? null" />
</x-section>
