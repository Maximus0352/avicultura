@extends('layouts.app')

@section('titre', 'Mon profil - Avicultura')

@section('contenu')
<h1 class="h3 mb-3">Mon profil</h1>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card"><div class="card-body text-center">
            <x-avatar :user="$utilisateur" :taille="128" />
            <div class="fw-semibold mt-2">{{ $utilisateur->nom }}</div>
            <div class="text-secondary small mb-3">{{ ucfirst($utilisateur->role) }}</div>
            <form method="POST" action="{{ route('profil.photo.store') }}" enctype="multipart/form-data" novalidate>
                @csrf
                <input type="file" name="photo" accept="image/png,image/jpeg,image/webp"
                       class="form-control form-control-sm @error('photo') is-invalid @enderror">
                @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <button type="submit" class="btn btn-primary btn-sm mt-2">Enregistrer la photo</button>
            </form>
            @if ($utilisateur->photo)
                <form method="POST" action="{{ route('profil.photo.destroy') }}" class="mt-2"
                      onsubmit="return confirm('Supprimer la photo ?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Supprimer la photo</button>
                </form>
            @endif
            <p class="text-secondary small mt-2 mb-0">JPG, PNG ou WebP, 2 Mo maximum.</p>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-body">
            <h2 class="h5">Informations</h2>
            <form method="POST" action="{{ route('profil.update') }}" novalidate>
                @csrf
                @method('PUT')
                <x-champ nom="nom" label="Nom" :valeur="$utilisateur->nom" />
                <x-champ nom="email" label="Courriel" type="email" :valeur="$utilisateur->email" />
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </form>
        </div></div>
        <div class="card"><div class="card-body">
            <h2 class="h5">Mot de passe</h2>
            <form method="POST" action="{{ route('profil.mot-de-passe') }}" novalidate>
                @csrf
                @method('PUT')
                <x-champ nom="current_password" label="Mot de passe actuel" type="password" />
                <x-champ nom="password" label="Nouveau mot de passe (8 caractères, lettres et chiffres)" type="password" />
                <x-champ nom="password_confirmation" label="Confirmation" type="password" />
                <button type="submit" class="btn btn-primary">Changer le mot de passe</button>
            </form>
        </div></div>
    </div>
</div>
@endsection