<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfilController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profil.edit', ['utilisateur' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $utilisateur = $request->user();

        $donnees = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($utilisateur->id)],
        ]);

        $utilisateur->update($donnees);

        return redirect()->route('profil.edit')->with('succes', 'Profil mis à jour.');
    }

    public function motDePasse(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
            'password.confirmed' => 'La confirmation ne correspond pas.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.letters' => 'Le mot de passe doit contenir au moins une lettre.',
            'password.numbers' => 'Le mot de passe doit contenir au moins un chiffre.',
        ]);

        $request->user()->update(['password' => $donnees['password']]);
        $request->session()->regenerate();

        return redirect()->route('profil.edit')->with('succes', 'Mot de passe modifié.');
    }

    public function enregistrerPhoto(Request $request): RedirectResponse
    {
        $request->validate([
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'photo.mimes' => 'La photo doit être au format JPG, PNG ou WebP.',
            'photo.max' => 'La photo ne doit pas dépasser 2 Mo.',
        ]);

        $utilisateur = $request->user();
        $source = @imagecreatefromstring((string) file_get_contents($request->file('photo')->getRealPath()));

        if ($source === false) {
            throw ValidationException::withMessages(['photo' => 'Ce fichier n\'est pas une image valide.']);
        }

        $largeur = imagesx($source);
        $hauteur = imagesy($source);
        $cote = min($largeur, $hauteur);

        $sortie = imagecreatetruecolor(256, 256);
        imagefill($sortie, 0, 0, imagecolorallocate($sortie, 255, 255, 255));
        imagecopyresampled($sortie, $source, 0, 0, intdiv($largeur - $cote, 2), intdiv($hauteur - $cote, 2), 256, 256, $cote, $cote);

        ob_start();
        imagejpeg($sortie, null, 85);
        $jpeg = (string) ob_get_clean();

        $chemin = 'photos/' . $utilisateur->id . '.jpg';
        Storage::disk('local')->put($chemin, $jpeg);

        $utilisateur->forceFill(['photo' => $chemin])->save();

        return redirect()->route('profil.edit')->with('succes', 'Photo mise à jour.');
    }

    public function supprimerPhoto(Request $request): RedirectResponse
    {
        $utilisateur = $request->user();

        if ($utilisateur->photo) {
            Storage::disk('local')->delete($utilisateur->photo);
            $utilisateur->forceFill(['photo' => null])->save();
        }

        return redirect()->route('profil.edit')->with('succes', 'Photo supprimée.');
    }

    public function photo(Request $request, User $user): StreamedResponse
    {
        $moi = $request->user();

        $autorise = (int) $moi->id === (int) $user->id
            || $moi->estAdmin()
            || ($moi->exploitation_id !== null && (int) $moi->exploitation_id === (int) $user->exploitation_id);

        abort_unless($autorise && $user->photo && Storage::disk('local')->exists($user->photo), 404);

        return Storage::disk('local')->response($user->photo, null, ['Cache-Control' => 'private, max-age=300']);
    }
}