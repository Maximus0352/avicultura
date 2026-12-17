@props([
    'nom', 'label', 'type' => 'text', 'valeur' => null, 'options' => [], 'vide' => null,
    'unite' => null, 'aide' => null, 'facultatif' => false, 'large' => false, 'reprendre' => true,
])
@php
    $courant = $reprendre && $type !== 'password' ? old($nom, $valeur) : null;
@endphp
<div class="field {{ $large || $type === 'textarea' ? 'w' : '' }} @error($nom) bad @enderror">
    <label for="{{ $nom }}">{{ $label }} @if ($facultatif)<em>(facultatif{{ is_string($facultatif) ? $facultatif : '' }})</em>@endif</label>
    <div class="in">
        @if ($type === 'select')
            <select id="{{ $nom }}" name="{{ $nom }}" {{ $attributes }}>
                @if ($vide !== null)
                    <option value="">{{ $vide }}</option>
                @endif
                @foreach ($options as $cle => $libelle)
                    <option value="{{ $cle }}" @selected((string) $courant === (string) $cle)>{{ $libelle }}</option>
                @endforeach
            </select>
        @elseif ($type === 'textarea')
            <textarea id="{{ $nom }}" name="{{ $nom }}" {{ $attributes }}>{{ $courant }}</textarea>
        @else
            <input type="{{ $type }}" id="{{ $nom }}" name="{{ $nom }}" value="{{ $courant }}" @if ($type === 'number') inputmode="decimal" @endif {{ $attributes }}>
        @endif
        @if ($unite)
            <span class="u">{{ $unite }}</span>
        @endif
    </div>
    @if ($aide)
        <small>{{ $aide }}</small>
    @endif
    @error($nom)
        <span class="err" role="alert">{{ $message }}</span>
    @enderror
</div>
