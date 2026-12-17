@extends('layouts.app')

@section('titre', 'Mon profil - Avicultura')

@section('contenu')
<x-entete titre="Mon profil" sous-titre="Vos informations personnelles et votre mot de passe." />

<div class="card form">
    <div class="fs">
        <header><h3>Photo de profil</h3><p>JPG, PNG ou WebP, 2 Mo maximum.</p></header>
        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
            <x-avatar :user="$utilisateur" classe="g64" />
            <form class="inline" method="POST" action="{{ route('profil.photo.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="file" id="photo" name="photo" accept="image/png,image/jpeg,image/webp" class="sr-only" data-auto tabindex="-1">
                <button type="button" class="btn" data-fichier="photo">Changer la photo</button>
                <noscript><input type="file" name="photo"><button type="submit" class="btn">Envoyer</button></noscript>
            </form>
            @if ($utilisateur->photo)
                <form class="inline" method="POST" action="{{ route('profil.photo.destroy') }}" data-confirm="Supprimer la photo ?"
                      data-message="Vos initiales seront affichées à la place." data-oui="Supprimer la photo" data-danger>
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn dg">Supprimer la photo</button>
                </form>
            @endif
            @error('photo')
                <div class="note ko" style="width:100%"><x-icone nom="warn" /><span>{{ $message }}</span></div>
            @enderror
        </div>
    </div>
    <form method="POST" action="{{ route('profil.update') }}" novalidate>
        @csrf
        @method('PUT')
        <div class="fs" style="border-top:1px solid var(--border)">
            <header><h3>Informations</h3><p>Le nom visible par votre équipe et l'adresse de connexion.</p></header>
            <div>
                <div class="fields">
                    <x-champ nom="nom" label="Nom" :valeur="$utilisateur->nom" large />
                    <x-champ nom="email" label="Adresse e-mail" type="email" :valeur="$utilisateur->email" large />
                </div>
                <button type="submit" class="btn pr" style="margin-top:16px">Enregistrer</button>
            </div>
        </div>
    </form>
    <form method="POST" action="{{ route('profil.mot-de-passe') }}" novalidate>
        @csrf
        @method('PUT')
        <div class="fs" style="border-top:1px solid var(--border)">
            <header><h3>Mot de passe</h3><p>8 caractères minimum, avec des lettres et des chiffres.</p></header>
            <div>
                <div class="fields">
                    <x-champ nom="current_password" label="Mot de passe actuel" type="password" autocomplete="current-password" large />
                    <x-champ nom="password" label="Nouveau mot de passe" type="password" autocomplete="new-password" large />
                    <x-champ nom="password_confirmation" label="Confirmation" type="password" autocomplete="new-password" large />
                </div>
                <button type="submit" class="btn pr" style="margin-top:16px">Changer le mot de passe</button>
            </div>
        </div>
    </form>
</div>
@endsection
