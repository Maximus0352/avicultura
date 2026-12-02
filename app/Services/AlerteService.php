<?php

namespace App\Services;

use App\Models\Alerte;
use App\Models\Intrant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AlerteService
{
    public function evaluer(int $intrantId): ?Alerte
    {
        return DB::transaction(function () use ($intrantId) {
            $intrant = Intrant::withoutGlobalScopes()->whereKey($intrantId)->lockForUpdate()->first();

            if ($intrant === null) {
                return null;
            }

            $active = Alerte::withoutGlobalScopes()
                ->where('intrant_id', $intrant->id)
                ->whereIn('statut', ['non_lue', 'lue'])
                ->first();

            if ($intrant->estCritique()) {
                if ($active !== null) {
                    return null;
                }

                return Alerte::create([
                    'exploitation_id' => $intrant->exploitation_id,
                    'intrant_id' => $intrant->id,
                    'type' => 'stock_critique',
                    'message' => Str::limit(
                        'Stock critique : ' . $intrant->nom
                            . ' (' . Intrant::formater($intrant->stock_actuel) . ' ' . $intrant->unite
                            . ', seuil ' . Intrant::formater($intrant->seuil_critique) . ' ' . $intrant->unite . ')',
                        250,
                        ''
                    ),
                    'statut' => 'non_lue',
                    'date_alerte' => now(),
                ]);
            }

            if ($active !== null) {
                $active->update(['statut' => 'resolue', 'date_resolution' => now()]);
            }

            return null;
        });
    }

    public function marquerLue(Alerte $alerte): bool
    {
        return DB::transaction(function () use ($alerte) {
            $courante = Alerte::whereKey($alerte->id)->lockForUpdate()->firstOrFail();

            if ($courante->statut !== 'non_lue') {
                return false;
            }

            $courante->update(['statut' => 'lue']);

            return true;
        });
    }
}