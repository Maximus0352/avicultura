<?php

namespace Database\Seeders;

use App\Models\BandeElevage;
use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\Mortalite;
use App\Models\Pesee;
use App\Models\Poulailler;
use App\Models\Production;
use App\Models\User;
use App\Services\DistributionService;
use App\Services\FinanceService;
use App\Services\ObservationSanitaireService;
use App\Services\StockService;
use App\Services\VenteService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $admin = new User(['nom' => 'Administrateur', 'email' => 'admin@avicultura.test', 'password' => 'Motdepasse1']);
            $admin->forceFill(['role' => 'admin', 'actif' => true])->save();

            $ferme = Exploitation::create([
                'nom' => 'Ferme Ambohimanarina', 'localisation' => 'Antananarivo',
                'type' => 'chair', 'capacite_totale' => 5000, 'statut' => 'active',
            ]);

            $responsable = new User(['nom' => 'Rakoto Responsable', 'email' => 'resp@avicultura.test', 'password' => 'Motdepasse1']);
            $responsable->forceFill(['role' => 'responsable', 'exploitation_id' => $ferme->id, 'actif' => true])->save();
            $agent = new User(['nom' => 'Rabe Agent', 'email' => 'agent@avicultura.test', 'password' => 'Motdepasse1']);
            $agent->forceFill(['role' => 'agent', 'exploitation_id' => $ferme->id, 'actif' => true])->save();

            Auth::login($responsable);

            $poulailler = Poulailler::create(['exploitation_id' => $ferme->id, 'code' => 'P1', 'nom' => 'Poulailler 1', 'capacite' => 1000, 'etat' => 'actif']);
            Poulailler::create(['exploitation_id' => $ferme->id, 'code' => 'P2', 'nom' => 'Poulailler 2', 'capacite' => 800, 'etat' => 'actif']);
            $production = Production::create(['exploitation_id' => $ferme->id, 'nom' => 'Poulet de chair', 'unite_production' => 'sujet']);

            $bande = BandeElevage::create([
                'exploitation_id' => $ferme->id, 'poulailler_id' => $poulailler->id, 'production_id' => $production->id,
                'code' => 'B-2026-01', 'date_debut' => now()->subDays(28)->toDateString(),
                'date_fin_prevue' => now()->addDays(14)->toDateString(), 'effectif_initial' => 800, 'statut' => 'en_cours',
            ]);

            $stock = app(StockService::class);
            $mais = Intrant::create(['exploitation_id' => $ferme->id, 'nom' => 'Maïs concassé', 'categorie' => 'aliment', 'unite' => 'kg', 'seuil_critique' => 100, 'prix_unitaire' => 1800, 'actif' => true]);
            $vaccin = Intrant::create(['exploitation_id' => $ferme->id, 'nom' => 'Vaccin Newcastle', 'categorie' => 'vaccin', 'unite' => 'dose', 'seuil_critique' => 50, 'prix_unitaire' => 300, 'actif' => true]);
            $stock->entree($responsable, $mais, 600, 'Stock initial');
            $stock->entree($responsable, $vaccin, 30, 'Stock initial');

            $distribution = app(DistributionService::class);
            foreach ([-6, -4, -2] as $decalage) {
                $distribution->creer($agent, [
                    'bande_id' => $bande->id, 'intrant_id' => $mais->id,
                    'date_distribution' => now()->addDays($decalage)->toDateString(), 'quantite' => 120,
                ]);
            }

            foreach ([[-20, 8], [-12, 12], [-5, 6]] as [$decalage, $quantite]) {
                Mortalite::create([
                    'exploitation_id' => $ferme->id, 'bande_id' => $bande->id, 'user_id' => $agent->id,
                    'date_mortalite' => now()->addDays($decalage)->toDateString(), 'quantite' => $quantite, 'motif' => 'maladie',
                ]);
            }

            foreach ([[-21, 7, 0.19], [-14, 14, 0.45], [-7, 21, 0.85], [-1, 27, 1.30]] as [$decalage, , $poids]) {
                Pesee::create([
                    'exploitation_id' => $ferme->id, 'bande_id' => $bande->id, 'user_id' => $agent->id,
                    'date_pesee' => now()->addDays($decalage)->toDateString(), 'nombre_sujets' => 25, 'poids_moyen' => $poids,
                ]);
            }

            app(VenteService::class)->creer($responsable, [
                'bande_id' => $bande->id, 'date_vente' => now()->subDay()->toDateString(), 'nombre_sujets' => 50, 'montant_total' => 450000,
            ]);
            app(FinanceService::class)->creer($responsable, [
                'type' => 'depense', 'categorie' => 'aliment', 'montant' => 216000,
                'date_operation' => now()->subDays(6)->toDateString(), 'bande_id' => $bande->id, 'description' => 'Achat de maïs',
            ]);

            if (app(\App\Services\AesEcbService::class)->cleConfiguree()) {
                app(ObservationSanitaireService::class)->creer($agent, [
                    'bande_id' => $bande->id, 'date_observation' => now()->subDays(3)->toDateString(),
                    'contenu_observation' => 'Quelques cas de coryza légers, surveillance renforcée.',
                ]);
            }

            Auth::logout();
        });
    }
}