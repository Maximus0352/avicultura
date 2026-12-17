@props(['nom', 'options', 'vide' => null, 'choisi' => null])
@php $choisi ??= is_string(request($nom)) ? request($nom) : null; @endphp
<select name="{{ $nom }}" class="ctl" aria-label="{{ $vide ?? $nom }}">
    @if ($vide !== null)
        <option value="">{{ $vide }}</option>
    @endif
    @foreach ($options as $cle => $libelle)
        <option value="{{ $cle }}" @selected((string) $choisi === (string) $cle)>{{ $libelle }}</option>
    @endforeach
</select>
