<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVenteRequest;
use App\Models\BandeElevage;
use App\Models\Vente;
use App\Services\EffectifService;
use App\Services\VenteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VenteController extends Controller
{
    public function __construct(private VenteService $service, private EffectifService $effectifs)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Vente::class);

        $request->validate([
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date'],
        ]);

        $tri = in_array($request->query('tri'), ['date_vente', 'nombre_sujets', 'montant_total'], true)
            ? $request->query('tri')
            : 'date_vente';
        $sens = $request->query('sens') === 'asc' ? 'asc' : 'desc';

        $filtrer = fn ($requete) => $requete
            ->when(
                ctype_digit((string) $request->query('bande')),
                fn ($q) => $q->where('bande_id', (int) $request->query('bande'))
            )
            ->when($request->query('du'), fn ($q, $du) => $q->where('date_vente', '>=', $du))
            ->when($request->query('au'), fn ($q, $au) => $q->where('date_vente', '<=', $au));

        $total = (float) $filtrer(Vente::query())->sum('montant_total');

        $ventes = $filtrer(Vente::with(['bande', 'user']))
            ->orderBy($tri, $sens)
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $bandes = BandeElevage::orderBy('code')->get();

        return view('ventes.index', compact('ventes', 'bandes', 'total'));
    }

    public function create(): View
    {
        Gate::authorize('create', Vente::class);

        return view('ventes.create', ['bandes' => $this->effectifs->bandesEnCoursAvecVivant()]);
    }

    public function store(StoreVenteRequest $request): RedirectResponse
    {
        $this->service->creer($request->user(), $request->validated());

        return redirect()->route('ventes.index')->with('succes', 'Vente enregistrée, recette créée.');
    }
}