<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-tete :titre="trim($__env->yieldContent('titre', 'Avicultura'))" />
</head>
<body>
    <div class="shell">
        <x-navigation />
        <div class="col">
            <x-barre />
            <main class="main">
                <div class="page">
                    @yield('contenu')
                </div>
            </main>
        </div>
    </div>
    <x-flash />
    <script src="{{ asset('js/avicultura.js') }}?v={{ @filemtime(public_path('js/avicultura.js')) }}"></script>
</body>
</html>
