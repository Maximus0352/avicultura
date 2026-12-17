<x-section titre="Identification" aide="Comment reconnaître ce bâtiment.">
    <x-champ nom="code" label="Code" maxlength="30" :valeur="$poulailler->code ?? null" />
    <x-champ nom="nom" label="Nom" :valeur="$poulailler->nom ?? null" />
    <x-champ nom="localisation" label="Localisation" facultatif :valeur="$poulailler->localisation ?? null" />
</x-section>
<x-section titre="Exploitation" aide="Capacité d'accueil et disponibilité.">
    <x-champ nom="capacite" label="Capacité" type="number" min="1" unite="sujets" :valeur="$poulailler->capacite ?? null" />
    <x-champ nom="etat" label="État" type="select" :options="['actif' => 'Actif', 'inactif' => 'Inactif', 'maintenance' => 'En maintenance']" :valeur="$poulailler->etat ?? 'actif'" />
</x-section>
