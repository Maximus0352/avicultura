<?php

namespace App\Console\Commands;

use App\Models\Intrant;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockDemoSortie extends Command
{
    protected $signature = 'stock:demo-sortie {utilisateur} {intrant} {quantite} {depart} {--naif}';

    protected $description = 'Usage interne de stock:demo-concurrence';

    protected $hidden = true;

    public function handle(StockService $stock): int
    {
        $utilisateur = User::findOrFail((int) $this->argument('utilisateur'));
        $intrant = Intrant::findOrFail((int) $this->argument('intrant'));
        $quantite = (float) $this->argument('quantite');
        $depart = (float) $this->argument('depart');

        while (microtime(true) < $depart) {
            usleep(1000);
        }

        try {
            if ($this->option('naif')) {
                $this->sortieNaive($utilisateur, $intrant->id, $quantite);
            } else {
                $stock->sortie($utilisateur, $intrant, $quantite);
            }

            $resultat = ['ok' => true, 'message' => 'Sortie acceptée'];
        } catch (ValidationException $exception) {
            $resultat = ['ok' => false, 'message' => collect($exception->errors())->flatten()->first()];
        } catch (\Throwable $exception) {
            $resultat = ['ok' => false, 'message' => $exception->getMessage()];
        }

        $this->line('RESULTAT:' . json_encode($resultat, JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }

    private function sortieNaive(User $utilisateur, int $intrantId, float $quantite): void
    {
        $courant = (float) DB::table('intrants')->where('id', $intrantId)->value('stock_actuel');

        if ($quantite > $courant) {
            throw ValidationException::withMessages(['quantite' => 'Stock insuffisant (version naïve)']);
        }

        usleep(500000);

        DB::table('intrants')->where('id', $intrantId)->update(['stock_actuel' => $courant - $quantite]);
        DB::table('mouvements_stock')->insert([
            'exploitation_id' => $utilisateur->exploitation_id,
            'intrant_id' => $intrantId,
            'user_id' => $utilisateur->id,
            'type' => 'sortie',
            'quantite' => $quantite,
            'motif' => 'Version naïve',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}