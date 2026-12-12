@props(['message', 'icone' => 'inbox', 'lien' => null, 'libelle' => null])
<div class="av-vide">
    <i class="bi bi-{{ $icone }}"></i>
    <div>{{ $message }}</div>
    @if ($lien && $libelle)
        <a href="{{ $lien }}" class="btn btn-primary btn-sm mt-3">{{ $libelle }}</a>
    @endif
</div>