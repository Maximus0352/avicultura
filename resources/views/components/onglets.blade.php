@props(['onglets', 'parametre', 'courant' => ''])
<div class="tabs">
    @foreach ($onglets as [$valeur, $libelle, $nombre])
        <a class="{{ (string) $courant === (string) $valeur ? 'on' : '' }}"
           href="{{ request()->fullUrlWithQuery([$parametre => $valeur === '' ? null : $valeur, 'page' => null]) }}">
            {{ $libelle }}<em>{{ $nombre }}</em>
        </a>
    @endforeach
</div>
