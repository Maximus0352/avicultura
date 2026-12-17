<?php

namespace App\Http\Controllers;

use App\Models\Alerte;
use App\Services\AlerteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AlerteController extends Controller
{
    public function __construct(private AlerteService $service)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Alerte::class);

        $statut = $request->query('statut', 'toutes');

        if (! in_array($statut, ['actives', 'non_lue', 'lue', 'resolue', 'toutes'], true)) {
            $statut = 'toutes';
        }

        $tri = in_array($request->query('tri'), ['date_alerte', 'statut'], true)
            ? $request->query('tri')
            : 'date_alerte';
        $sens = $request->query('sens') === 'asc' ? 'asc' : 'desc';

        $alertes = Alerte::with('intrant')
            ->when($statut === 'actives', fn ($requete) => $requete->whereIn('statut', ['non_lue', 'lue']))
            ->when(in_array($statut, Alerte::STATUTS, true), fn ($requete) => $requete->where('statut', $statut))
            ->orderBy($tri, $sens)
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $compteurs = Alerte::query()
            ->selectRaw('statut, COUNT(*) AS total')
            ->groupBy('statut')
            ->pluck('total', 'statut')
            ->map(fn ($total) => (int) $total)
            ->all();

        return view('alertes.index', compact('alertes', 'statut', 'compteurs'));
    }

    public function lue(Alerte $alerte): RedirectResponse
    {
        Gate::authorize('marquerLue', $alerte);

        $reussi = $this->service->marquerLue($alerte);

        return redirect()->route('alertes.index')->with(
            $reussi ? 'succes' : 'erreur',
            $reussi ? 'Alerte marquée comme lue.' : 'Cette alerte ne peut plus être marquée comme lue.'
        );
    }
}