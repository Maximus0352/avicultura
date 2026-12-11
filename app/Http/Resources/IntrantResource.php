<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IntrantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'categorie' => $this->categorie,
            'unite' => $this->unite,
            'stock_actuel' => $this->stock_actuel,
            'seuil_critique' => $this->seuil_critique,
            'critique' => $this->estCritique(),
            'actif' => $this->actif,
        ];
    }
}