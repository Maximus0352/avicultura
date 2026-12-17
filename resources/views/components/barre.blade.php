@php
    $utilisateur = auth()->user();
    $modules = [
        'exploitations' => 'Exploitations', 'utilisateurs' => 'Utilisateurs', 'poulaillers' => 'Poulaillers',
        'productions' => 'Productions', 'bandes' => 'Bandes d\'élevage', 'mortalites' => 'Mortalités', 'pesees' => 'Pesées',
        'activites' => 'Activités', 'observations' => 'Observations sanitaires', 'intrants' => 'Intrants et stocks',
        'distributions' => 'Alimentation', 'alertes' => 'Alertes', 'ventes' => 'Ventes', 'finances' => 'Finances',
    ];
    $autres = ['dashboard' => 'Tableau de bord', 'mon-exploitation' => 'Mon exploitation', 'profil' => 'Mon profil'];
    [$module, $action] = array_pad(explode('.', (string) request()->route()?->getName(), 2), 2, null);
    $libelle = $modules[$module] ?? $autres[$module] ?? 'Avicultura';
    $sousPage = isset($modules[$module]) && $action !== 'index';

    // La recherche s'applique à la liste du module courant.
    [$cible, $invite] = match (true) {
        $utilisateur->estAdmin() && $module === 'utilisateurs' => ['utilisateurs.index', 'Rechercher un utilisateur…'],
        $utilisateur->estAdmin() => ['exploitations.index', 'Rechercher une exploitation…'],
        $module === 'intrants' => ['intrants.index', 'Rechercher un intrant…'],
        $module === 'utilisateurs' => ['utilisateurs.index', 'Rechercher un utilisateur…'],
        $module === 'poulaillers' => ['poulaillers.index', 'Rechercher un poulailler…'],
        $module === 'productions' => ['productions.index', 'Rechercher une production…'],
        default => ['bandes.index', 'Rechercher une bande…'],
    };
@endphp
<header class="top">
    <button type="button" class="btn ic gh burger" aria-label="Menu" data-ouvrir-nav><x-icone nom="menu" :taille="20" /></button>
    <div class="crumb">
        @if ($sousPage)
            <a class="up" href="{{ route($module . '.index') }}">{{ $libelle }}</a><span class="up">/</span>
            <b>@yield('fil', $libelle)</b>
        @else
            <b>{{ $libelle }}</b>
        @endif
    </div>
    <form class="search" role="search" method="GET" action="{{ route($cible) }}">
        <x-icone nom="search" :taille="16" />
        <input type="search" name="q" placeholder="{{ $invite }}" aria-label="{{ $invite }}">
    </form>
    @unless ($utilisateur->estAdmin())
        <a class="btn ic gh bell" href="{{ route('alertes.index') }}" aria-label="Alertes">
            <x-icone nom="bell" :taille="19" />
            @if (\App\Models\Alerte::where('statut', 'non_lue')->exists())
                <i></i>
            @endif
        </a>
    @endunless
    <button type="button" class="btn ic gh" data-theme-toggle aria-label="Changer de thème" title="Thème clair ou sombre"><x-icone nom="moon" /></button>
    <button type="button" data-menu="menu-compte" aria-label="Menu du compte" aria-haspopup="true" aria-expanded="false" style="border:0;background:none;padding:0;border-radius:50%"><x-avatar :user="$utilisateur" /></button>
    <div class="pop" id="menu-compte" hidden>
        <div class="hd"><b>{{ $utilisateur->nom }}</b>{{ $utilisateur->libelleRole() }}</div>
        <a href="{{ route('profil.edit') }}"><x-icone nom="user" :taille="16" /> Mon profil</a>
        <button type="button" data-theme-toggle><x-icone nom="sun" :taille="16" /> Thème clair ou sombre</button>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="dg"><x-icone nom="out" :taille="16" /> Déconnexion</button>
        </form>
    </div>
</header>
