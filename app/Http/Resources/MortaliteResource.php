<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MortaliteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'bande_id' => $this->bande_id,
            'date_mortalite' => $this->date_mortalite->toDateString(),
            'quantite' => $this->quantite,
            'motif' => $this->motif,
            'observation' => $this->observation,
        ];
    }
}