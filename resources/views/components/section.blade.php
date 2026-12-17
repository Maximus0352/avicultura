@props(['titre' => null, 'aide' => null])
<div class="fs">
    @if ($titre)
        <header>
            <h3>{{ $titre }}</h3>
            @if ($aide)
                <p>{{ $aide }}</p>
            @endif
        </header>
    @endif
    <div class="fields">{{ $slot }}</div>
</div>
