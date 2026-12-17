<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIntrantRequest;
use App\Http\Requests\UpdateIntrantRequest;
use App\Models\Intrant;
use App\Models\MouvementStock;
use App\Services\IntrantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class IntrantController extends Controller
{
    public function __construct(private IntrantService $service)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Intrant::class);

        $tri = in_array($request->query('tri'), ['nom', 'categorie', 'stock_actuel', 'seuil_critique', 'prix_unitaire'], true)
            ? $request->query('tri')
            : 'nom';
        $sens = $request->query('sens') === 'desc' ? 'desc' : 'asc';

        $intrants = Intrant::query()
            ->when($request->query('q'), fn ($requete, $terme) => $requete->where('nom', 'like', "%{$terme}%"))
            ->when(
                array_key_exists((string) $request->query('categorie'), Intrant::CATEGORIES),
                fn ($requete) => $requete->where('categorie', $request->query('categorie'))
            )
            ->when(
                in_array($request->query('actif'), ['0', '1'], true),
                fn ($requete) => $requete->where('actif', $request->query('actif') === '1')
            )
            ->when(
                $request->query('critique') === '1',
                fn ($requete) => $requete->whereColumn('stock_actuel', '<=', 'seuil_critique')
            )
            ->orderBy($tri, $sens)
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        // Compteurs des onglets : même recherche et même catégorie.
        $base = Intrant::query()
            ->when($request->query('q'), fn ($requete, $terme) => $requete->where('nom', 'like', "%{$terme}%"))
            ->when(
                array_key_exists((string) $request->query('categorie'), Intrant::CATEGORIES),
                fn ($requete) => $requete->where('categorie', $request->query('categorie'))
            );
        $compteurs = [
            'tous' => (clone $base)->count(),
            'actifs' => (clone $base)->where('actif', true)->count(),
            'critiques' => (clone $base)->whereColumn('stock_actuel', '<=', 'seuil_critique')->count(),
            'inactifs' => (clone $base)->where('actif', false)->count(),
        ];

        return view('intrants.index', compact('intrants', 'compteurs'));
    }

    public function show(Request $request, Intrant $intrant): View
    {
        Gate::authorize('view', $intrant);

        $mouvements = $intrant->mouvements()
            ->with('user')
            ->when(
                array_key_exists((string) $request->query('type'), MouvementStock::TYPES),
                fn ($requete) => $requete->where('type', $request->query('type'))
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('intrants.show', compact('intrant', 'mouvements'));
    }

    public function create(): View
    {
        Gate::authorize('create', Intrant::class);

        return view('intrants.create');
    }

    public function store(StoreIntrantRequest $request): RedirectResponse
    {
        $this->service->creer($request->user(), $request->validated());

        return redirect()->route('intrants.index')->with('succes', 'Intrant créé.');
    }

    public function edit(Intrant $intrant): View
    {
        Gate::authorize('update', $intrant);

        return view('intrants.edit', [
            'intrant' => $intrant,
            'verrouille' => $intrant->mouvements()->exists(),
        ]);
    }

    public function update(UpdateIntrantRequest $request, Intrant $intrant): RedirectResponse
    {
        $this->service->modifier($intrant, $request->validated());

        return redirect()->route('intrants.index')->with('succes', 'Intrant modifié.');
    }

    public function basculer(Intrant $intrant): RedirectResponse
    {
        Gate::authorize('changerStatut', $intrant);

        $this->service->basculerActif($intrant);

        return redirect()->route('intrants.index')->with('succes', 'Statut de l\'intrant mis à jour.');
    }
}