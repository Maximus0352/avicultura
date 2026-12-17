@props(['action', 'id', 'nom', 'actif'])
@php $verbe = $actif ? 'Désactiver' : 'Activer'; @endphp
<button type="button" class="btn sm ic gh" data-menu="{{ $id }}" aria-label="Autres actions" aria-haspopup="true" aria-expanded="false"><x-icone nom="more" /></button>
<div class="pop" id="{{ $id }}" hidden>
    <form method="POST" action="{{ $action }}" data-confirm="{{ $verbe }} « {{ $nom }} » ?" data-oui="{{ $verbe }}"
          data-message="{{ $actif ? 'Cet élément sera désactivé. Vous pourrez le réactiver à tout moment.' : 'Cet élément sera de nouveau actif immédiatement.' }}"
          @if ($actif) data-danger @endif>
        @csrf
        @method('PATCH')
        <button type="submit" class="{{ $actif ? 'dg' : '' }}">{{ $verbe }}</button>
    </form>
</div>
