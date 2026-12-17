<?php

namespace App\Providers;

use App\Models\Activite;
use App\Models\Alerte;
use App\Models\BandeElevage;
use App\Models\DistributionAliment;
use App\Models\Intrant;
use App\Models\Mortalite;
use App\Models\MouvementStock;
use App\Models\OperationFinanciere;
use App\Models\Poulailler;
use App\Models\Vente;
use App\Services\DashboardCache;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination.avicultura');
        Route::resourceVerbs(['create' => 'creer', 'edit' => 'modifier']);
        
        foreach ([Activite::class, Alerte::class, BandeElevage::class, DistributionAliment::class, Intrant::class,
                  Mortalite::class, MouvementStock::class, OperationFinanciere::class, Poulailler::class, Vente::class] as $modele) {
            $modele::saved(fn ($objet) => DashboardCache::invalider($objet->exploitation_id));
            $modele::deleted(fn ($objet) => DashboardCache::invalider($objet->exploitation_id));
        }    
    }
}