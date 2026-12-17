<!DOCTYPE html>
<html lang="fr">
<head>
    <x-tete :titre="$titre . ' - Avicultura'" />
</head>
<body>
    <main class="erreur">
        <div class="card state ko">
            <span class="g"><x-icone nom="warn" :taille="22" /></span>
            <b>{{ $titre }}</b>
            <p>{{ $message }}</p>
            <a class="btn pr" href="{{ url('/') }}">Retour à l'accueil</a>
        </div>
    </main>
</body>
</html>
