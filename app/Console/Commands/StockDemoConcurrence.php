<?php

namespace App\Console\Commands;

use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

class StockDemoConcurrence extends Command
{
    private const NOM_DEMO = 'DEMO CONCURRENCE';

    protected $signature = 'stock:demo-concurrence {--naif : Version sans verrou, pour montrer le problème} {--delai=10 : Secondes avant le départ simultané}';

    protected $description = 'Démonstration : deux processus retirent en même temps les 5 derniers sacs d\'un intrant';

    public function handle(StockService $stock): int
    {
        if (app()->environment('production', 'testing')) {
            $this->error('Commande réservée à la base de développement.');

            return self::FAILURE;
        }

        $this->nettoyer();

        try {
            $exploitation = Exploitation::create([
                'nom' => self::NOM_DEMO,
                'localisation' => 'Démonstration',
                'type' => 'chair',
                'capacite_totale' => 1000,
                'statut' => 'active',
            ]);

            $utilisateur = new User([
                'nom' => 'Démo concurrence',
                'email' => 'demo.concurrence@avicultura.test',
                'password' => 'Motdepasse1',
            ]);
            $utilisateur->forceFill(['role' => 'responsable', 'exploitation_id' => $exploitation->id])->save();

            $intrant = Intrant::create([
                'exploitation_id' => $exploitation->id,
                'nom' => 'Sacs de maïs',
                'categorie' => 'aliment',
                'unite' => 'sac',
                'seuil_critique' => 0,
                'prix_unitaire' => 0,
                'actif' => true,
            ]);
            $stock->entree($utilisateur, $intrant, 5, 'Stock initial');

            $mode = $this->option('naif') ? 'SANS verrou (version naïve)' : 'AVEC verrou (StockService)';
            $this->info("Stock de départ : 5 sacs. Deux processus veulent en retirer 5 en même temps. Mode : {$mode}.");
            $this->line('Attente du départ simultané...');

            $resultats = $this->lancer($utilisateur->id, $intrant->id);

            $this->table(
                ['Processus', 'Résultat', 'Détail'],
                collect($resultats)->map(fn ($resultat, $numero) => [
                    $numero,
                    $resultat['ok'] ? 'ACCEPTÉ' : 'REFUSÉ',
                    $resultat['message'],
                ])->all()
            );

            $final = DB::table('intrants')->where('id', $intrant->id)->value('stock_actuel');
            $sorties = DB::table('mouvements_stock')->where('intrant_id', $intrant->id)->where('type', 'sortie');
            $nombre = (clone $sorties)->count();
            $retire = (float) (clone $sorties)->sum('quantite');

            $this->line('Stock final : ' . Intrant::formater($final) . ' sac(s)');
            $this->line("Sorties enregistrées : {$nombre}, soit " . Intrant::formater($retire) . ' sac(s) retiré(s) pour 5 en stock');

            if ($retire > 5) {
                $this->error('ANOMALIE : plus de sacs retirés qu\'il n\'y en avait. Le stock final (0) est pourtant valide pour le CHECK : seul le verrou protège de cette perte.');
            } else {
                $this->info('CORRECT : une seule sortie acceptée, la seconde a attendu le verrou puis a été refusée.');
            }
        } finally {
            $this->nettoyer();
        }

        return self::SUCCESS;
    }

    private function lancer(int $utilisateurId, int $intrantId): array
    {
        $depart = microtime(true) + (float) $this->option('delai');
        $processus = [];

        foreach ([1, 2] as $numero) {
            $commande = [
                PHP_BINARY, base_path('artisan'), 'stock:demo-sortie',
                (string) $utilisateurId, (string) $intrantId, '5', sprintf('%.3f', $depart),
            ];

            if ($this->option('naif')) {
                $commande[] = '--naif';
            }

            $enfant = new Process($commande, base_path(), ['XDEBUG_MODE' => 'off']);
            $enfant->setTimeout(180);
            $enfant->start();
            $processus[$numero] = $enfant;
        }

        $resultats = [];

        foreach ($processus as $numero => $enfant) {
            $enfant->wait();

            $trouve = preg_match('/RESULTAT:(\{.*\})/', $enfant->getOutput(), $correspondance);
            $resultats[$numero] = $trouve
                ? json_decode($correspondance[1], true)
                : ['ok' => false, 'message' => 'Aucun résultat : ' . trim($enfant->getErrorOutput())];
        }

        return $resultats;
    }

    private function nettoyer(): void
    {
        $ids = DB::table('exploitations')->where('nom', self::NOM_DEMO)->pluck('id');

        DB::table('alertes')->whereIn('exploitation_id', $ids)->delete();
        DB::table('mouvements_stock')->whereIn('exploitation_id', $ids)->delete();
        DB::table('intrants')->whereIn('exploitation_id', $ids)->delete();
        DB::table('users')->whereIn('exploitation_id', $ids)->delete();
        DB::table('exploitations')->whereIn('id', $ids)->delete();
    }
}