@props(['retour', 'libelle' => 'Enregistrer', 'annuler' => 'Annuler'])
<div class="ff">
    <a class="btn" href="{{ $retour }}">{{ $annuler }}</a>
    <button type="submit" class="btn pr">{{ $libelle }}</button>
</div>
