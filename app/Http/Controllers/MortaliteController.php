<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMortaliteRequest;
use App\Http\Requests\UpdateMortaliteRequest;
use App\Models\BandeElevage;
use App\Models\HistoriqueModification;
use App\Models\Mortalite;
use App\Services\EffectifService;
use App\Services\MortaliteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MortaliteController extends Controller
{
    public function __construct(private MortaliteService $service, private EffectifService $effectifs)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Mortalite::class);

        $request->validate([
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date'],
        ]);

        $tri = in_array($request->query('tri'), ['date_mortalite', 'quantite', 'motif'], true)
            ? $request->query('tri')
            : 'date_mortalite';
        $sens = $request->query('sens') === 'asc' ? 'asc' : 'desc';

        $mortalites = Mortalite::with(['bande', 'user'])
            ->when(
                ctype_digit((string) $request->query('bande')),
                fn ($requete) => $requete->where('bande_id', (int) $request->query('bande'))
            )
            ->when(
                array_key_exists((string) $request->query('motif'), Mortalite::MOTIFS),
                fn ($requete) => $requete->where('motif', $request->query('motif'))
            )
            ->when($request->query('du'), fn ($requete, $du) => $requete->where('date_mortalite', '>=', $du))
            ->when($request->query('au'), fn ($requete, $au) => $requete->where('date_mortalite', '<=', $au))
            ->orderBy($tri, $sens)
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $bandes = BandeElevage::orderBy('code')->get();

        return view('mortalites.index', compact('mortalites', 'bandes'));
    }

    public function create(): View
    {
        Gate::authorize('create', Mortalite::class);

        return view('mortalites.create', ['bandes' => $this->bandesEnCours()]);
    }

    public function store(StoreMortaliteRequest $request): RedirectResponse
    {
        $this->service->creer($request->user(), $request->validated());

        return redirect()->route('mortalites.index')->with('succes', 'Mortalité enregistrée.');
    }

    public function edit(Mortalite $mortalite): View
    {
        Gate::authorize('update', $mortalite);

        $mortalite->load('bande');

        return view('mortalites.edit', [
            'mortalite' => $mortalite,
            'historique' => $this->historique($mortalite),
        ]);
    }

    public function update(UpdateMortaliteRequest $request, Mortalite $mortalite): RedirectResponse
    {
        $resultat = $this->service->corriger($request->user(), $mortalite, $request->validated());

        return redirect()->route('mortalites.edit', $mortalite)->with(
            'succes',
            $resultat->wasChanged() ? 'Mortalité corrigée.' : 'Aucune modification à enregistrer.'
        );
    }

    private function bandesEnCours(): Collection
    {
        return BandeElevage::where('statut', 'en_cours')
            ->withSum('mortalites', 'quantite')
            ->withSum('ventes', 'nombre_sujets')
            ->orderBy('code')
            ->get()
            ->each(fn (BandeElevage $bande) => $bande->setAttribute('vivant', $this->effectifs->depuisCumuls($bande)));
    }

    private function historique(Mortalite $mortalite): Collection
    {
        return HistoriqueModification::with('user')
            ->where('table_concernee', 'mortalites')
            ->where('enregistrement_id', $mortalite->id)
            ->orderByDesc('date_modification')
            ->orderByDesc('id')
            ->get()
            ->map(fn (HistoriqueModification $entree) => [
                'date' => $entree->date_modification,
                'auteur' => $entree->user->nom,
                'changements' => collect($entree->nouvelles_valeurs)
                    ->filter(fn ($valeur, $champ) => ($entree->anciennes_valeurs[$champ] ?? null) !== $valeur)
                    ->map(fn ($valeur, $champ) => [
                        'avant' => $entree->anciennes_valeurs[$champ] ?? null,
                        'apres' => $valeur,
                    ]),
            ]);
    }
}