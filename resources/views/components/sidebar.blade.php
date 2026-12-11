@php
    $role = auth()->user()->role;
    $rubriques = match ($role) {
        'admin' => [
            ['Tableau de bord', 'dashboard'],
            ['Exploitations', 'exploitations.index'],
            ['Utilisateurs', 'utilisateurs.index'],
        ],
        'responsable' => [
            ['Tableau de bord', 'dashboard'],
            ['Mon exploitation', 'mon-exploitation.edit'],
            ['Utilisateurs', 'utilisateurs.index'],
            ['Poulaillers', 'poulaillers.index'],
            ['Productions', 'productions.index'],
            ['Bandes d\'élevage', 'bandes.index'],
            ['Intrants et stocks', 'intrants.index'],
            ['Alimentation', 'distributions.index'],
            ['Activités', 'activites.index'],
            ['Mortalités', 'mortalites.index'],
            ['Pesées', 'pesees.index'],
            ['Ventes', 'ventes.index'],
            ['Finances', 'finances.index'],
            ['Alertes', 'alertes.index'],
            ['Observations sanitaires', 'observations.index'],
        ],
        'agent' => [
            ['Tableau de bord', 'dashboard'],
            ['Bandes d\'élevage', 'bandes.index'],
            ['Alimentation', 'distributions.index'],
            ['Activités', 'activites.index'],
            ['Mortalités', 'mortalites.index'],
            ['Pesées', 'pesees.index'],
            ['Stocks', 'intrants.index'],
            ['Alertes', 'alertes.index'],
            ['Observations sanitaires', 'observations.index'],
        ],
    };
@endphp
<nav class="av-sidebar">
    <ul class="nav flex-column">
        @foreach ($rubriques as [$libelle, $route])
            <li class="nav-item">
                @if ($route)
                    <a class="nav-link {{ request()->routeIs($route, \Illuminate\Support\Str::before($route, '.') . '.*') ? 'active' : '' }}" href="{{ route($route) }}">{{ $libelle }}</a>
                @else
                    <span class="nav-link disabled">{{ $libelle }}</span>
                @endif
            </li>
        @endforeach
    </ul>
</nav>