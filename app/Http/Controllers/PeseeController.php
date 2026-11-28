<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePeseeRequest;
use App\Http\Requests\UpdatePeseeRequest;
use App\Models\BandeElevage;
use App\Models\Pesee;
use App\Services\EffectifService;
use App\Services\HistoriqueService;
use App\Services\PeseeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PeseeController extends Controller
{
    public function __construct(
        private PeseeService $service,
        private EffectifService $effectifs,
        private HistoriqueService $historiques
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Pesee::class);

        $request->validate([
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date'],
        ]);

        $tri = in_array($request->query('tri'), ['date_pesee', 'nombre_sujets', 'poids_moyen'], true)
            ? $request->query('tri')
            : 'date_pesee';
        $sens = $request->query('sens') === 'asc' ? 'asc' : 'desc';

        $pesees = Pesee::with(['bande', 'user'])
            ->when(
                ctype_digit((string) $request->query('bande')),
                fn ($requete) => $requete->where('bande_id', (int) $request->query('bande'))
            )
            ->when($request->query('du'), fn ($requete, $du) => $requete->where('date_pesee', '>=', $du))
            ->when($request->query('au'), fn ($requete, $au) => $requete->where('date_pesee', '<=', $au))
            ->orderBy($tri, $sens)
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $bandes = BandeElevage::orderBy('code')->get();

        return view('pesees.index', compact('pesees', 'bandes'));
    }

    public function create(): View
    {
        Gate::authorize('create', Pesee::class);

        return view('pesees.create', ['bandes' => $this->effectifs->bandesEnCoursAvecVivant()]);
    }

    public function store(StorePeseeRequest $request): RedirectResponse
    {
        $this->service->creer($request->user(), $request->validated());

        return redirect()->route('pesees.index')->with('succes', 'Pesée enregistrée.');
    }

    public function edit(Pesee $pesee): View
    {
        Gate::authorize('update', $pesee);

        $pesee->load('bande');

        return view('pesees.edit', [
            'pesee' => $pesee,
            'historique' => $this->historiques->liste('pesees', $pesee->id),
        ]);
    }

    public function update(UpdatePeseeRequest $request, Pesee $pesee): RedirectResponse
    {
        $resultat = $this->service->corriger($request->user(), $pesee, $request->validated());

        return redirect()->route('pesees.edit', $pesee)->with(
            'succes',
            $resultat->wasChanged() ? 'Pesée corrigée.' : 'Aucune modification à enregistrer.'
        );
    }
}