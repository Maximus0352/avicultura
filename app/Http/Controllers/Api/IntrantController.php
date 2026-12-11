<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\IntrantResource;
use App\Models\Intrant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class IntrantController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Intrant::class);

        $intrants = Intrant::query()
            ->when($request->query('critique') === '1', fn ($requete) => $requete->whereColumn('stock_actuel', '<=', 'seuil_critique'))
            ->orderBy('nom')
            ->paginate(15)
            ->withQueryString();

        return IntrantResource::collection($intrants);
    }
}