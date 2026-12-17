@props(['bandes'])
@foreach ($bandes as $bande)
    @php
        $age = $bande->ageEnJours();
        $duree = max(1, $bande->dureeEnJours());
        $avancement = min(100, (int) round($age / $duree * 100));
    @endphp
    <div class="batch">
        <div>
            <a class="lk" href="{{ route('bandes.show', $bande) }}">{{ $bande->code }}</a>
            <small style="display:block">{{ $bande->poulailler->code }}, {{ $bande->production->nom }}</small>
        </div>
        <div class="p">
            <div>
                <span>Jour {{ $age }} sur {{ $duree }}</span>
                @if ($age > $duree)
                    <span style="color:var(--warn);font-weight:600">Fin prévue dépassée</span>
                @else
                    <span>{{ $avancement }} %</span>
                @endif
            </div>
            <div class="meter"><i style="width:{{ $avancement }}%"></i></div>
        </div>
        <div class="v"><b>{{ number_format($bande->vivant, 0, ',', ' ') }}</b><br>vivants ({{ $bande->effectif_initial > 0 ? (int) round($bande->vivant / $bande->effectif_initial * 100) : 0 }} %)</div>
    </div>
@endforeach
