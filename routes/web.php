<?php

use App\Http\Controllers\ActiviteController;
use App\Http\Controllers\AlerteController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BandeElevageController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DistributionAlimentController;
use App\Http\Controllers\ExploitationController;
use App\Http\Controllers\IntrantController;
use App\Http\Controllers\MonExploitationController;
use App\Http\Controllers\MouvementStockController;
use App\Http\Controllers\MortaliteController;
use App\Http\Controllers\ObservationSanitaireController;
use App\Http\Controllers\OperationFinanciereController;
use App\Http\Controllers\PeseeController;
use App\Http\Controllers\PoulaillerController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VenteController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/tableau-de-bord');

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/connexion', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware(['auth', 'actif'])->group(function () {
    Route::post('/deconnexion', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/tableau-de-bord', DashboardController::class)->name('dashboard');

    Route::middleware('role:admin')->group(function () {
        Route::resource('exploitations', ExploitationController::class)->except(['show', 'destroy']);
        Route::patch('/exploitations/{exploitation}/statut', [ExploitationController::class, 'basculer'])->name('exploitations.statut');
    });

    Route::middleware(['role:admin,responsable', 'exploitation.active'])->group(function () {
        Route::resource('utilisateurs', UserController::class)
            ->parameters(['utilisateurs' => 'utilisateur'])
            ->except(['show', 'destroy']);
        Route::patch('/utilisateurs/{utilisateur}/statut', [UserController::class, 'basculer'])->name('utilisateurs.statut');
    });

    Route::middleware(['role:responsable', 'exploitation.active'])->group(function () {
        Route::get('/mon-exploitation', [MonExploitationController::class, 'edit'])->name('mon-exploitation.edit');
        Route::put('/mon-exploitation', [MonExploitationController::class, 'update'])->name('mon-exploitation.update');

        Route::resource('poulaillers', PoulaillerController::class)
            ->parameters(['poulaillers' => 'poulailler'])
            ->except(['show', 'destroy']);
        Route::resource('productions', ProductionController::class)
            ->parameters(['productions' => 'production'])
            ->except(['show', 'destroy']);
        Route::resource('bandes', BandeElevageController::class)
            ->parameters(['bandes' => 'bande'])
            ->only(['create', 'store', 'edit', 'update']);
        
        Route::post('/bandes/{bande}/demarrer', [BandeElevageController::class, 'demarrer'])->name('bandes.demarrer');
        Route::post('/bandes/{bande}/terminer', [BandeElevageController::class, 'terminer'])->name('bandes.terminer');
        Route::post('/bandes/{bande}/annuler', [BandeElevageController::class, 'annuler'])->name('bandes.annuler');
        
        Route::resource('mortalites', MortaliteController::class)
            ->parameters(['mortalites' => 'mortalite'])
            ->only(['edit', 'update']); 
        Route::resource('pesees', PeseeController::class)
            ->parameters(['pesees' => 'pesee'])
            ->only(['edit', 'update']);
        Route::resource('activites', ActiviteController::class)
            ->parameters(['activites' => 'activite'])
            ->only(['edit', 'update']); 
        Route::resource('intrants', IntrantController::class)
            ->parameters(['intrants' => 'intrant'])
            ->only(['create', 'store', 'edit', 'update']);
            
        Route::patch('/intrants/{intrant}/statut', [IntrantController::class, 'basculer'])->name('intrants.statut');  
        Route::patch('/alertes/{alerte}/lue', [AlerteController::class, 'lue'])->name('alertes.lue');
        
        Route::resource('ventes', VenteController::class)->only(['index', 'create', 'store']);
        Route::resource('finances', OperationFinanciereController::class)->only(['index', 'create', 'store']);
    });

    Route::middleware(['role:responsable,agent', 'exploitation.active'])->group(function () {
        Route::resource('bandes', BandeElevageController::class)
            ->parameters(['bandes' => 'bande'])
            ->only(['index', 'show']);
        Route::resource('mortalites', MortaliteController::class)
            ->parameters(['mortalites' => 'mortalite'])
            ->only(['index', 'create', 'store']);
        Route::resource('pesees', PeseeController::class)
            ->parameters(['pesees' => 'pesee'])
            ->only(['index', 'create', 'store']);
        Route::resource('activites', ActiviteController::class)
            ->parameters(['activites' => 'activite'])
            ->only(['index', 'create', 'store']);
        Route::resource('intrants', IntrantController::class)
            ->parameters(['intrants' => 'intrant'])
            ->only(['index', 'show']);
            
        Route::post('/intrants/{intrant}/mouvements', [MouvementStockController::class, 'store'])->name('intrants.mouvements.store');
        
        Route::resource('distributions', DistributionAlimentController::class)
            ->only(['index', 'create', 'store']);

        Route::get('/alertes', [AlerteController::class, 'index'])->name('alertes.index');
        
        Route::resource('observations', ObservationSanitaireController::class)
            ->only(['index', 'create', 'store', 'show']);    
    });
});

Route::middleware(['auth', 'actif'])->group(function () {
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/mot-de-passe', [ProfilController::class, 'motDePasse'])->name('profil.mot-de-passe');
    Route::post('/profil/photo', [ProfilController::class, 'enregistrerPhoto'])->name('profil.photo.store');
    Route::delete('/profil/photo', [ProfilController::class, 'supprimerPhoto'])->name('profil.photo.destroy');
    Route::get('/photos/{user}', [ProfilController::class, 'photo'])->name('profil.photo');
});