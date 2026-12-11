<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMortaliteRequest;
use App\Http\Resources\MortaliteResource;
use App\Services\MortaliteService;

class MortaliteController extends Controller
{
    public function store(StoreMortaliteRequest $request, MortaliteService $service): MortaliteResource
    {
        return new MortaliteResource($service->creer($request->user(), $request->validated()));
    }
}