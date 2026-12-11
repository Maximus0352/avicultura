<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class JetonController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $utilisateur = User::where('email', $donnees['email'])->first();

        if (! $utilisateur || ! $utilisateur->actif || ! Hash::check($donnees['password'], $utilisateur->password)) {
            Log::warning('Echec de connexion API', ['email' => $donnees['email'], 'ip' => $request->ip()]);

            return response()->json(['message' => 'Identifiants incorrects ou compte désactivé.'], 401);
        }

        if ($utilisateur->estAdmin()) {
            return response()->json(['message' => 'Ce compte n\'a pas accès à l\'API.'], 403);
        }

        return response()->json([
            'token' => $utilisateur->createToken('api')->plainTextToken,
            'type' => 'Bearer',
        ], 201);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Jeton révoqué.']);
    }
}