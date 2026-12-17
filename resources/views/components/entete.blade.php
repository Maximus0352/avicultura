@props(['titre', 'sousTitre' => null])
<div class="ph">
    <div>
        <h1>{{ $titre }}{{ $badges ?? '' }}</h1>
        @if ($sousTitre)
            <p>{{ $sousTitre }}</p>
        @endif
    </div>
    @if (! $slot->isEmpty())
        <div class="acts">{{ $slot }}</div>
    @endif
</div>
