@extends('layouts.guest')

@section('titre', 'Connexion - Avicultura')

@section('contenu')
<div class="login">
    <div class="ph1">
        <div class="brand"><x-logo /><span style="display:inline">Avicultura</span></div>
        <div>
            <h2>Votre élevage, bande après bande.</h2>
            <p>Bandes, stocks, alimentation et finances de votre exploitation avicole, au même endroit.</p>
        </div>
    </div>
    <div class="rt">
        <button type="button" class="btn ic gh th" aria-label="Changer de thème" data-theme-toggle><x-icone nom="moon" /></button>
        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf
            <h1>Connexion</h1>
            <p class="sub">Accédez à votre espace de gestion.</p>
            <x-champ nom="email" label="Adresse e-mail" type="email" autocomplete="username" autofocus />
            <x-champ nom="password" label="Mot de passe" type="password" autocomplete="current-password" />
            <button type="submit" class="btn pr">Se connecter</button>
        </form>
    </div>
</div>
@endsection
