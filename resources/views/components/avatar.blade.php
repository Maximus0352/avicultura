@props(['user', 'taille' => 36])
@if ($user->photo)
    <img src="{{ route('profil.photo', $user) }}?v={{ $user->updated_at?->timestamp }}" alt="Photo de {{ $user->nom }}"
         width="{{ $taille }}" height="{{ $taille }}" class="rounded-circle" style="object-fit:cover">
@else
    <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-semibold"
          style="width:{{ $taille }}px;height:{{ $taille }}px;background:#E0A526;color:#243026">{{ mb_strtoupper(mb_substr($user->nom, 0, 1)) }}</span>
@endif