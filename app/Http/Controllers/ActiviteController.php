<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreActiviteRequest;
use App\Http\Requests\UpdateActiviteRequest;
use App\Models\Activite;
use App\Models\BandeElevage;
use App\Services\EffectifService;
use App\Services\ActiviteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ActiviteController extends Controller
{
    public function __construct(private ActiviteService $service)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Activite::class);

        $request->validate([
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date'],
        ]);

        $tri = in_array($request->query('tri'), ['date_activite', 'type'], true)
            ? $request->query('tri')
            : 'date_activite';
        $sens = $request->query('sens') === 'asc' ? 'asc' : 'desc';

        $activites = Activite::with(['bande', 'user'])
            ->when(
                ctype_digit((string) $request->query('bande')),
                fn ($requete) => $requete->where('bande_id', (int) $request->query('bande'))
            )
            ->when(
                array_key_exists((string) $request->query('type'), Activite::TYPES),
                fn ($requete) => $requete->where('type', $request->query('type'))
            )
            ->when($request->query('du'), fn ($requete, $du) => $requete->where('date_activite', '>=', $du))
            ->when($request->query('au'), fn ($requete, $au) => $requete->where('date_activite', '<=', $au))
            ->orderBy($tri, $sens)
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $bandes = BandeElevage::orderBy('code')->get();

        return view('activites.index', compact('activites', 'bandes'));
    }

    public function create(): View
    {
        Gate::authorize('create', Activite::class);

        return view('activites.create', [
            'bandes' => app(EffectifService::class)->bandesEnCoursAvecVivant(),
        ]);
    }

    public function store(StoreActiviteRequest $request): RedirectResponse
    {
        $this->service->creer($request->user(), $request->validated());

        return redirect()->route('activites.index')->with('succes', 'Activité enregistrée.');
    }

    public function edit(Activite $activite): View
    {
        Gate::authorize('update', $activite);

        $activite->load('bande');

        return view('activites.edit', compact('activite'));
    }

    public function update(UpdateActiviteRequest $request, Activite $activite): RedirectResponse
    {
        $this->service->modifier($activite, $request->validated());

        return redirect()->route('activites.index')->with('succes', 'Activité modifiée.');
    }
}