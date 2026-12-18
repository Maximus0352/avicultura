<?php

namespace App\Services\Concerns;

use App\Exceptions\ChiffrementException;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

trait ExecuteUnScriptPython
{
    /**
     * Lance un script du dossier crypto/ : JSON sur stdin, JSON sur stdout.
     * Les secrets passent par l'environnement du processus, jamais par la ligne de commande.
     */
    private function executerScript(string $script, string $commande, array $donnees, array $environnement): array
    {
        $processus = new Process(
            [config('chiffrement.python'), base_path($script), $commande],
            base_path(),
            $environnement + ['PYTHONUTF8' => '1']
        );
        $processus->setInput(json_encode($donnees ?: new \stdClass()));
        $processus->setTimeout(120);
        $processus->run();

        $sortie = json_decode($processus->getOutput(), true);

        if (! $processus->isSuccessful() || ! is_array($sortie) || isset($sortie['erreur'])) {
            Log::error('Echec du chiffrement', [
                'script' => $script,
                'commande' => $commande,
                'erreur' => is_array($sortie) ? ($sortie['erreur'] ?? 'inconnue') : 'sortie invalide',
                'code' => $processus->getExitCode(),
            ]);

            throw new ChiffrementException('Le service de chiffrement est indisponible.');
        }

        return $sortie;
    }
}
