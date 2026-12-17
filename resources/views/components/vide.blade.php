@props(['message', 'icone' => 'info', 'lien' => null, 'libelle' => null, 'aide' => null])
<div class="state">
    <span class="g"><x-icone :nom="$icone" :taille="22" /></span>
    <b>{{ $message }}</b>
    @if ($aide)
        <p>{{ $aide }}</p>
    @endif
    @if ($lien && $libelle)
        <a href="{{ $lien }}" class="btn pr"><x-icone nom="plus" :taille="16" />{{ $libelle }}</a>
    @endif
</div>
