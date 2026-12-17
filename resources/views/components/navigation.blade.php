@php
    $utilisateur = auth()->user();
    $role = $utilisateur->role;
    $alertes = $role === 'admin' ? 0 : \App\Models\Alerte::whereIn('statut', ['non_lue', 'lue'])->count();

    $menus = [
        'admin' => [
            'Pilotage' => [['Tableau de bord', 'dashboard', 'home'], ['Exploitations', 'exploitations.index', 'bld'], ['Utilisateurs', 'utilisateurs.index', 'users']],
        ],
        'responsable' => [
            'Pilotage' => [['Tableau de bord', 'dashboard', 'home'], ['Mon exploitation', 'mon-exploitation.edit', 'farm']],
            'Élevage' => [['Bandes d\'élevage', 'bandes.index', 'layers'], ['Poulaillers', 'poulaillers.index', 'coop'], ['Productions', 'productions.index', 'tag'], ['Mortalités', 'mortalites.index', 'pulse'], ['Pesées', 'pesees.index', 'scale'], ['Activités', 'activites.index', 'clip'], ['Observations sanitaires', 'observations.index', 'shield']],
            'Stocks' => [['Intrants et stocks', 'intrants.index', 'box'], ['Alimentation', 'distributions.index', 'wheat'], ['Alertes', 'alertes.index', 'bell']],
            'Gestion' => [['Ventes', 'ventes.index', 'cart'], ['Finances', 'finances.index', 'wallet'], ['Utilisateurs', 'utilisateurs.index', 'users']],
        ],
        'agent' => [
            'Pilotage' => [['Tableau de bord', 'dashboard', 'home']],
            'Élevage' => [['Bandes d\'élevage', 'bandes.index', 'layers'], ['Mortalités', 'mortalites.index', 'pulse'], ['Pesées', 'pesees.index', 'scale'], ['Activités', 'activites.index', 'clip'], ['Observations sanitaires', 'observations.index', 'shield']],
            'Stocks' => [['Intrants et stocks', 'intrants.index', 'box'], ['Alimentation', 'distributions.index', 'wheat'], ['Alertes', 'alertes.index', 'bell']],
        ],
    ];

    $actif = fn (string $route) => request()->routeIs($route, \Illuminate\Support\Str::before($route, '.') . '.*');

    $bas = [
        'admin' => [['Accueil', 'dashboard', 'home'], ['Exploitations', 'exploitations.index', 'bld'], ['Utilisateurs', 'utilisateurs.index', 'users']],
        'responsable' => [['Accueil', 'dashboard', 'home'], ['Bandes', 'bandes.index', 'layers'], ['Stocks', 'intrants.index', 'box'], ['Alertes', 'alertes.index', 'bell']],
        'agent' => [['Accueil', 'dashboard', 'home'], ['Bandes', 'bandes.index', 'layers'], ['Mortalités', 'mortalites.index', 'pulse'], ['Alertes', 'alertes.index', 'bell']],
    ];
@endphp
<aside class="side">
    <div class="brand"><x-logo /><span>Avicultura</span></div>
    <nav class="nav" aria-label="Navigation principale">
        @foreach ($menus[$role] as $section => $liens)
            <h4>{{ $section }}</h4>
            @foreach ($liens as [$libelle, $route, $icone])
                <a class="nv {{ $actif($route) ? 'on' : '' }}" href="{{ route($route) }}" title="{{ $libelle }}" @if ($actif($route)) aria-current="page" @endif>
                    <x-icone :nom="$icone" /><span>{{ $libelle }}</span>
                    @if ($route === 'alertes.index' && $alertes > 0)
                        <b class="cnt">{{ $alertes }}</b>
                    @endif
                </a>
            @endforeach
        @endforeach
    </nav>
    <div class="who">
        <a href="{{ route('profil.edit') }}" aria-label="Mon profil"><x-avatar :user="$utilisateur" /></a>
        <div class="t"><b>{{ $utilisateur->nom }}</b><small>{{ $utilisateur->libelleRole() }}</small></div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn ic gh sm" style="color:var(--side-text)" title="Déconnexion" aria-label="Déconnexion"><x-icone nom="out" :taille="17" /></button>
        </form>
    </div>
</aside>
<div class="scrim"></div>
<nav class="bn" aria-label="Navigation mobile">
    @foreach ($bas[$role] as [$libelle, $route, $icone])
        <a class="{{ $actif($route) ? 'on' : '' }}" href="{{ route($route) }}"><x-icone :nom="$icone" :taille="20" />{{ $libelle }}</a>
    @endforeach
    <button type="button" data-ouvrir-nav><x-icone nom="menu" :taille="20" />Menu</button>
</nav>
