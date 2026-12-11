<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BandeElevageResource;
use App\Models\BandeElevage;
use App\Services\EffectifService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class BandeController extends Controller
{
    public function __construct(private EffectifService $effectifs)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', BandeElevage::class);

        $bandes = BandeElevage::with(['poulailler', 'production'])
            ->withSum('mortalites', 'quantite')
            ->withSum('ventes', 'nombre_sujets')
            ->when(
                in_array($request->query('statut'), ['planifiee', 'en_cours', 'terminee', 'annulee'], true),
                fn ($requete) => $requete->where('statut', $request->query('statut'))
            )
            ->orderByDesc('date_debut')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $bandes->getCollection()->each(
            fn (BandeElevage $bande) => $bande->setAttribute('effectif_vivant', $this->effectifs->depuisCumuls($bande))
        );

        return BandeElevageResource::collection($bandes);
    }

    public function show(BandeElevage $bande): BandeElevageResource
    {
        Gate::authorize('view', $bande);

        $bande->load(['poulailler', 'production']);
        $bande->setAttribute('effectif_vivant', $this->effectifs->vivant($bande));

        return new BandeElevageResource($bande);
    }
}