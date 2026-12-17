@props(['action', 'actifs' => [], 'conserves' => ['tri', 'sens']])
<form method="GET" action="{{ $action }}" class="filters">
    @foreach ($conserves as $conserve)
        @if (is_string(request($conserve)))
            <input type="hidden" name="{{ $conserve }}" value="{{ request($conserve) }}">
        @endif
    @endforeach
    {{ $slot }}
    <button type="submit" class="btn no-js">Filtrer</button>
    @if (collect($actifs)->contains(fn ($nom) => request()->filled($nom)))
        <a class="btn gh" href="{{ $action }}">Réinitialiser</a>
    @endif
</form>
