@props(['colonne', 'defaut' => null, 'sens' => 'desc'])
@php
    $courant = request('tri', $defaut);
    $ordre = in_array(request('sens'), ['asc', 'desc'], true) ? request('sens') : $sens;
    $suivant = $courant === $colonne && $ordre === 'asc' ? 'desc' : 'asc';
@endphp
<a href="{{ request()->fullUrlWithQuery(['tri' => $colonne, 'sens' => $suivant, 'page' => null]) }}">{{ $slot }}@if ($courant === $colonne)<span aria-hidden="true">{{ $ordre === 'asc' ? '↑' : '↓' }}</span>@endif</a>
