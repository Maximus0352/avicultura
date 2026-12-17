<?php

namespace App\Http\Controllers;

use App\Exceptions\ChiffrementException;
use App\Http\Requests\StoreObservationRequest;
use App\Models\BandeElevage;
use App\Models\ObservationSanitaire;
use App\Services\EffectifService;
use App\Services\ObservationSanitaireService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ObservationSanitaireController extends Controller
{
    public function __construct(private ObservationSanitaireService $service)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ObservationSanitaire::class);

        $observations = ObservationSanitaire::with(['bande', 'user'])
            ->select('id', 'exploitation_id', 'bande_id', 'user_id', 'date_observation', 'created_at', 'updated_at')
            ->when($request->user()->estAgent(), fn ($requete) => $requete->where('user_id', $request->user()->id))
            ->when(
                ctype_digit((string) $request->query('bande')),
                fn ($requete) => $requete->where('bande_id', (int) $request->query('bande'))
            )
            ->orderByDesc('date_observation')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $bandes = BandeElevage::orderBy('code')->get();

        return view('observations.index', compact('observations', 'bandes'));
    }

    public function create(): View
    {
        Gate::authorize('create', ObservationSanitaire::class);

        return view('observations.create', [
            'bandes' => app(EffectifService::class)->bandesEnCoursAvecVivant(),
        ]);
    }

    public function store(StoreObservationRequest $request): RedirectResponse
    {
        try {
            $this->service->creer($request->user(), $request->validated());
        } catch (ChiffrementException) {
            return back()->with('erreur', 'Le chiffrement est indisponible : l\'observation n\'a pas été enregistrée.');
        }

        return redirect()->route('observations.index')->with('succes', 'Observation chiffrée et enregistrée.');
    }

    public function show(Request $request, ObservationSanitaire $observation): Response|RedirectResponse
    {
        Gate::authorize('view', $observation);

        try {
            $texte = $this->service->lire($observation, $request->user());
        } catch (ChiffrementException) {
            return redirect()->route('observations.index')
                ->with('erreur', 'Impossible de déchiffrer cette observation.');
        }

        $observation->load(['bande', 'user']);

        return response()
            ->view('observations.show', compact('observation', 'texte'))
            ->header('Cache-Control', 'no-store, private');
    }
}