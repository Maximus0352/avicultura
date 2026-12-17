@php
    $verrouille = isset($bande) && $bande->statut === 'en_cours';
    $dateDebut = isset($bande) ? $bande->date_debut->format('Y-m-d') : null;
    $dateFin = isset($bande) ? $bande->date_fin_prevue->format('Y-m-d') : null;
@endphp

@if ($verrouille)
    <x-section titre="Cycle" aide="Bande en cours : seule la date de fin prévue peut être modifiée.">
        <dl class="kv field w" style="padding:0">
            <dt>Code</dt><dd>{{ $bande->code }}</dd>
            <dt>Poulailler</dt><dd>{{ $bande->poulailler->code }} - {{ $bande->poulailler->nom }}</dd>
            <dt>Production</dt><dd>{{ $bande->production->nom }}</dd>
            <dt>Date de début</dt><dd>{{ $bande->date_debut->format('d/m/Y') }}</dd>
            <dt>Effectif initial</dt><dd class="num">{{ number_format($bande->effectif_initial, 0, ',', ' ') }}</dd>
        </dl>
        <x-champ nom="date_fin_prevue" label="Date de fin prévue" type="date" :valeur="$dateFin" />
    </x-section>
@else
    <x-section titre="Affectation" aide="Le bâtiment et le type de production.">
        <x-champ nom="code" label="Code de la bande" maxlength="30" :valeur="$bande->code ?? null" large />
        <x-champ nom="poulailler_id" label="Poulailler" type="select" vide="Choisir un poulailler" :valeur="$bande->poulailler_id ?? null"
                 :options="$poulaillers->mapWithKeys(fn ($p) => [$p->id => $p->code . ' - ' . $p->nom . ' (capacité ' . number_format($p->capacite, 0, ',', ' ') . ')'])->all()" />
        <x-champ nom="production_id" label="Production" type="select" vide="Choisir une production" :valeur="$bande->production_id ?? null" :options="$productions->pluck('nom', 'id')->all()" />
    </x-section>
    <x-section titre="Cycle" aide="Les dates et l'effectif de départ.">
        <x-champ nom="date_debut" label="Date de début" type="date" :valeur="$dateDebut" />
        <x-champ nom="date_fin_prevue" label="Date de fin prévue" type="date" :valeur="$dateFin" />
        <x-champ nom="effectif_initial" label="Effectif initial" type="number" min="1" unite="sujets" :valeur="$bande->effectif_initial ?? null" />
    </x-section>
@endif
