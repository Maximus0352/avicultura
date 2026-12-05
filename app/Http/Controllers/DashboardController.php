<?php

namespace App\Http\Controllers;

use App\Models\Alerte;
use App\Models\BandeElevage;
use App\Models\Activite;
use App\Models\DistributionAliment;
use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $service)
    {
    }

    public function __invoke(Request $request): View
    {
        $utilisateur = $request->user();

        return match ($utilisateur->role) {
            'responsable' => $this->responsable($request),
            'agent' => $this->agent(),
            default => $this->admin(),
        };
    }

    private function responsable(Request $request): View
    {
        $request->validate(['du' => ['nullable', 'date'], 'au' => ['nullable', 'date']]);

        $du = $request->query('du', now()->startOfMonth()->toDateString());
        $au = $request->query('au', now()->toDateString());

        return view('responsable.dashboard', [
            'stats' => $this->service->responsable((int) $request->user()->exploitation_id, $du, $au),
            'activites' => Activite::with('bande')->orderByDesc('date_activite')->orderByDesc('id')->limit(5)->get(),
            'du' => $du,
            'au' => $au,
        ]);
    }

    private function agent(): View
    {
        return view('agent.dashboard', [
            'bandes' => BandeElevage::where('statut', 'en_cours')->orderBy('code')->get(),
            'distributions' => DistributionAliment::with(['bande', 'intrant'])->orderByDesc('date_distribution')->orderByDesc('id')->limit(5)->get(),
            'activites' => Activite::with('bande')->orderByDesc('date_activite')->orderByDesc('id')->limit(5)->get(),
            'critiques' => Intrant::where('actif', true)->whereColumn('stock_actuel', '<=', 'seuil_critique')->orderBy('nom')->get(),
            'alertes' => Alerte::whereIn('statut', ['non_lue', 'lue'])->count(),
        ]);
    }

    private function admin(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'exploitations' => Exploitation::count(),
                'actives' => Exploitation::where('statut', 'active')->count(),
                'inactives' => Exploitation::where('statut', 'inactive')->count(),
                'utilisateurs' => User::count(),
            ],
        ]);
    }
}