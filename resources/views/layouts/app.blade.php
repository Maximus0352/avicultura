<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titre', 'Avicultura')</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/avicultura.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
</head>
<body>
    <nav class="navbar av-barre">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold text-white" href="{{ route('dashboard') }}">Avicultura</a>
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('profil.edit') }}" class="d-flex align-items-center gap-2 text-white text-decoration-none">
                    <x-avatar :user="auth()->user()" :taille="36" />
                    <div class="text-end lh-sm">
                        <div class="fw-semibold">{{ auth()->user()->nom }}</div>
                        <small>{{ ucfirst(auth()->user()->role) }}</small>
                    </div>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm">Déconnexion</button>
                </form>
            </div>
        </div>
    </nav>
        <div class="av-conteneur">
        <x-sidebar />
        <main class="av-contenu py-4 px-4">
            <x-flash />
            @yield('contenu')
        </main>
    </div>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/avicultura.js') }}"></script>
</body>
</html>