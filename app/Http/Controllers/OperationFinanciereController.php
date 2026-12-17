<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOperationRequest;
use App\Models\Activite;
use App\Models\BandeElevage;
use App\Models\OperationFinanciere;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OperationFinanciereController extends Controller
{
    public function __construct(private FinanceService $service)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', OperationFinanciere::class);

        $request->validate([
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date'],
        ]);

        $du = $request->query('du', now()->startOfMonth()->toDateString());
        $au = $request->query('au', now()->toDateString());

        $tri = in_array($request->query('tri'), ['date_operation', 'montant', 'categorie'], true)
            ? $request->query('tri')
            : 'date_operation';
        $sens = $request->query('sens') === 'asc' ? 'asc' : 'desc';

        $filtre = OperationFinanciere::query()
            ->whereDate('date_operation', '>=', $du)
            ->whereDate('date_operation', '<=', $au)
            ->when(
                in_array($request->query('type'), ['depense', 'recette'], true),
                fn ($requete) => $requete->where('type', $request->query('type'))
            )
            ->when($request->query('categorie'), fn ($requete, $categorie) => $requete->where('categorie', $categorie))
            ->when(
                ctype_digit((string) $request->query('bande')),
                fn ($requete) => $requete->where('bande_id', (int) $request->query('bande'))
            );

        $totaux = $this->service->totaux($filtre);

        $operations = (clone $filtre)->with(['bande', 'user'])
            ->orderBy($tri, $sens)
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $bandes = BandeElevage::orderBy('code')->get();

        // Compteurs des onglets : même période, catégorie et bande, tous types confondus.
        $compteurs = OperationFinanciere::query()
            ->whereDate('date_operation', '>=', $du)
            ->whereDate('date_operation', '<=', $au)
            ->when($request->query('categorie'), fn ($requete, $categorie) => $requete->where('categorie', $categorie))
            ->when(
                ctype_digit((string) $request->query('bande')),
                fn ($requete) => $requete->where('bande_id', (int) $request->query('bande'))
            )
            ->selectRaw('type, COUNT(*) AS total')
            ->groupBy('type')
            ->pluck('total', 'type')
            ->map(fn ($total) => (int) $total)
            ->all();

        return view('finances.index', compact('operations', 'bandes', 'totaux', 'du', 'au', 'compteurs'));
    }

    public function create(): View
    {
        Gate::authorize('create', OperationFinanciere::class);

        return view('finances.create', [
            'bandes' => BandeElevage::where('statut', '<>', 'annulee')->orderBy('code')->get(),
            'activites' => Activite::with('bande')->orderByDesc('date_activite')->limit(100)->get(),
        ]);
    }

    public function store(StoreOperationRequest $request): RedirectResponse
    {
        $this->service->creer($request->user(), $request->validated());

        return redirect()->route('finances.index')->with('succes', 'Opération enregistrée.');
    }
}