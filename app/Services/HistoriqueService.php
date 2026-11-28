<?php

namespace App\Services;

use App\Models\HistoriqueModification;
use App\Models\User;
use Illuminate\Support\Collection;

class HistoriqueService
{
    public function enregistrer(User $acteur, string $table, int $enregistrementId, array $anciennes, array $nouvelles): HistoriqueModification
    {
        return HistoriqueModification::create([
            'exploitation_id' => $acteur->exploitation_id,
            'user_id' => $acteur->id,
            'table_concernee' => $table,
            'enregistrement_id' => $enregistrementId,
            'anciennes_valeurs' => $anciennes,
            'nouvelles_valeurs' => $nouvelles,
            'date_modification' => now(),
        ]);
    }

    public function liste(string $table, int $enregistrementId): Collection
    {
        return HistoriqueModification::with('user')
            ->where('table_concernee', $table)
            ->where('enregistrement_id', $enregistrementId)
            ->orderByDesc('date_modification')
            ->orderByDesc('id')
            ->get()
            ->map(fn (HistoriqueModification $entree) => [
                'date' => $entree->date_modification,
                'auteur' => $entree->user->nom,
                'changements' => collect($entree->nouvelles_valeurs)
                    ->filter(fn ($valeur, $champ) => ($entree->anciennes_valeurs[$champ] ?? null) !== $valeur)
                    ->map(fn ($valeur, $champ) => [
                        'avant' => $entree->anciennes_valeurs[$champ] ?? null,
                        'apres' => $valeur,
                    ]),
            ]);
    }
}