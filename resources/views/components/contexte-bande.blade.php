@props(['bandes', 'choisie' => null])
@php
    // Fiche de contexte affichée à côté des saisies terrain : une par bande proposée.
    $bandes = \Illuminate\Database\Eloquent\Collection::make($bandes)->loadMissing('poulailler');
    $effectifs = app(\App\Services\EffectifService::class);
@endphp
@foreach ($bandes as $bande)
    <div class="card ctx" data-bande="{{ $bande->id }}" @if ((string) $choisie !== (string) $bande->id) hidden @endif>
        <div class="ch"><h3>Bande {{ $bande->code }}</h3><x-statut-bande :statut="$bande->statut" /></div>
        <dl class="kv">
            <dt>Poulailler</dt><dd>{{ $bande->poulailler->code }}, {{ $bande->poulailler->nom }}</dd>
            <dt>Cycle</dt><dd>Jour {{ $bande->ageEnJours() }} sur {{ $bande->dureeEnJours() }}</dd>
            <dt>Effectif vivant</dt><dd class="num">{{ number_format($bande->vivant ?? $effectifs->vivant($bande), 0, ',', ' ') }}</dd>
            <dt>Fin prévue</dt><dd>{{ $bande->date_fin_prevue->format('d/m/Y') }}</dd>
        </dl>
    </div>
@endforeach
@if ($bandes->isNotEmpty() && ! $choisie)
    <div class="card pad muted" data-bande-vide>Choisissez une bande pour voir son cycle et son effectif.</div>
@endif
