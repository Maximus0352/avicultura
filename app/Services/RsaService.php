<?php

namespace App\Services;

use App\Exceptions\ChiffrementException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class RsaService
{
    public function chiffrer(string $texte, string $contexte): string
    {
        $resultat = $this->executer('chiffrer', ['texte' => $texte, 'aad' => $contexte]);

        return json_encode(Arr::only($resultat, ['v', 'ck', 'n', 'cf']));
    }

    public function dechiffrer(string $paquet, string $contexte): string
    {
        $donnees = json_decode($paquet, true);

        if (! is_array($donnees)) {
            throw new ChiffrementException('Paquet chiffré invalide.');
        }

        $resultat = $this->executer('dechiffrer', Arr::only($donnees, ['v', 'ck', 'n', 'cf']) + ['aad' => $contexte]);

        return (string) ($resultat['texte'] ?? '');
    }

    public function genererCles(): void
    {
        $this->executer('generer', []);
    }

    public function clesExistent(): bool
    {
        return is_file($this->chemin('private.pem')) && is_file($this->chemin('public.pem'));
    }

    private function chemin(string $nom): string
    {
        return rtrim((string) config('chiffrement.dossier'), '/\\') . DIRECTORY_SEPARATOR . $nom;
    }

    private function executer(string $commande, array $donnees): array
    {
        $processus = new Process(
            [config('chiffrement.python'), base_path(config('chiffrement.script')), $commande],
            base_path(),
            [
                'RSA_KEY_DIR' => (string) config('chiffrement.dossier'),
                'RSA_KEY_PASSPHRASE' => (string) config('chiffrement.passphrase'),
                'PYTHONUTF8' => '1',
            ]
        );
        $processus->setInput(json_encode($donnees ?: new \stdClass()));
        $processus->setTimeout(120);
        $processus->run();

        $sortie = json_decode($processus->getOutput(), true);

        if (! $processus->isSuccessful() || ! is_array($sortie) || isset($sortie['erreur'])) {
            Log::error('Echec du chiffrement', [
                'commande' => $commande,
                'erreur' => is_array($sortie) ? ($sortie['erreur'] ?? 'inconnue') : 'sortie invalide',
                'code' => $processus->getExitCode(),
            ]);

            throw new ChiffrementException('Le service de chiffrement est indisponible.');
        }

        return $sortie;
    }
}