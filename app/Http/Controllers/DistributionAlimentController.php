<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDistributionRequest;
use App\Models\BandeElevage;
use App\Models\DistributionAliment;
use App\Models\Intrant;
use App\Services\EffectifService;
use App\Services\DistributionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DistributionAlimentController extends Controller
{
    public function __construct(private DistributionService $service)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', DistributionAliment::class);

        $request->validate([
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date'],
        ]);

        $tri = in_array($request->query('tri'), ['date_distribution', 'quantite'], true)
            ? $request->query('tri')
            : 'date_distribution';
        $sens = $request->query('sens') === 'asc' ? 'asc' : 'desc';

        $distributions = DistributionAliment::with(['bande', 'intrant', 'user'])
            ->when(
                ctype_digit((string) $request->query('bande')),
                fn ($requete) => $requete->where('bande_id', (int) $request->query('bande'))
            )
            ->when(
                ctype_digit((string) $request->query('intrant')),
                fn ($requete) => $requete->where('intrant_id', (int) $request->query('intrant'))
            )
            ->when($request->query('du'), fn ($requete, $du) => $requete->where('date_distribution', '>=', $du))
            ->when($request->query('au'), fn ($requete, $au) => $requete->where('date_distribution', '<=', $au))
            ->orderBy($tri, $sens)
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $bandes = BandeElevage::orderBy('code')->get();
        $intrants = Intrant::where('categorie', 'aliment')->orderBy('nom')->get();

        return view('distributions.index', compact('distributions', 'bandes', 'intrants'));
    }

    public function create(): View
    {
        Gate::authorize('create', DistributionAliment::class);

        return view('distributions.create', [
            'bandes' => app(EffectifService::class)->bandesEnCoursAvecVivant(),
            'intrants' => Intrant::where('categorie', 'aliment')->where('actif', true)->orderBy('nom')->get(),
        ]);
    }

    public function store(StoreDistributionRequest $request): RedirectResponse
    {
        $this->service->creer($request->user(), $request->validated());

        return redirect()->route('distributions.index')->with('succes', 'Distribution enregistrée, stock mis à jour.');
    }
}