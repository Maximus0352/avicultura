<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-tete :titre="trim($__env->yieldContent('titre', 'Avicultura'))" />
</head>
<body>
    @yield('contenu')
    <x-flash />
    <script src="{{ asset('js/avicultura.js') }}?v={{ @filemtime(public_path('js/avicultura.js')) }}"></script>
</body>
</html>
