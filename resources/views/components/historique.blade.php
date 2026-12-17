@props(['historique', 'champs', 'format'])
<div class="card">
    <div class="ch"><h3>Historique des corrections</h3></div>
    @forelse ($historique as $entree)
        <div class="rows">
            <div style="display:block">
                <span class="muted">{{ $entree['date']->format('d/m/Y H:i') }}, {{ $entree['auteur'] }}</span>
                @foreach ($entree['changements'] as $champ => $changement)
                    <div><b>{{ $champs[$champ] ?? $champ }}</b> : {{ $format($champ, $changement['avant']) }} → {{ $format($champ, $changement['apres']) }}</div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="pad muted">Aucune correction enregistrée.</div>
    @endforelse
</div>
