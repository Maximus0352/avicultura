<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BandeElevageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'statut' => $this->statut,
            'poulailler' => $this->poulailler?->code,
            'production' => $this->production?->nom,
            'date_debut' => $this->date_debut->toDateString(),
            'date_fin_prevue' => $this->date_fin_prevue->toDateString(),
            'date_fin_reelle' => $this->date_fin_reelle?->toDateString(),
            'effectif_initial' => $this->effectif_initial,
            'effectif_vivant' => $this->effectif_vivant,
        ];
    }
}