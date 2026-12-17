@props(['titre'])
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $titre }}</title>
<script>
    (function () {
        var d = document.documentElement;
        d.classList.add('js');
        try { d.dataset.theme = localStorage.getItem('avi-theme') === 'dark' ? 'dark' : 'light'; } catch (e) { d.dataset.theme = 'light'; }
    })();
</script>
<link href="{{ asset('css/avicultura.css') }}?v={{ @filemtime(public_path('css/avicultura.css')) }}" rel="stylesheet">
