<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMouvementRequest;
use App\Models\Intrant;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;

class MouvementStockController extends Controller
{
    public function __construct(private StockService $stock)
    {
    }

    public function store(StoreMouvementRequest $request, Intrant $intrant): RedirectResponse
    {
        $donnees = $request->validated();
        $acteur = $request->user();
        $quantite = $donnees['quantite'];
        $motif = $donnees['motif'] ?? null;

        match ($donnees['type']) {
            'entree' => $this->stock->entree($acteur, $intrant, $quantite, $motif),
            'sortie' => $this->stock->sortie($acteur, $intrant, $quantite, $motif),
            'ajustement_hausse' => $this->stock->ajustement($acteur, $intrant, $quantite, 'augmentation', $motif),
            'ajustement_baisse' => $this->stock->ajustement($acteur, $intrant, $quantite, 'diminution', $motif),
        };

        return redirect()->route('intrants.show', $intrant)->with('succes', 'Mouvement enregistré.');
    }
}