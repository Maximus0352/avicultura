@props(['user', 'classe' => ''])
<span class="av {{ $classe }}">
    @if ($user->photo)
        <img src="{{ route('profil.photo', $user) }}?v={{ $user->updated_at?->timestamp }}" alt="Photo de {{ $user->nom }}">
    @else
        {{ mb_strtoupper(collect(explode(' ', trim($user->nom)))->filter()->take(2)->map(fn ($mot) => mb_substr($mot, 0, 1))->implode('')) }}
    @endif
</span>
