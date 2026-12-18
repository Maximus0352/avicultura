<?php

namespace App\Services;

use App\Exceptions\ChiffrementException;
use App\Services\Concerns\ExecuteUnScriptPython;
use Illuminate\Support\Arr;

/**
 * @deprecated Ancien chiffrement (RSA-OAEP + AES-GCM, paquets v1). Conservé uniquement
 * pour relire et migrer les données existantes vers AesEcbService ; ne plus l'utiliser pour chiffrer.
 */
class RsaService
{
    use ExecuteUnScriptPython;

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
        return $this->executerScript(
            (string) config('chiffrement.script'),
            $commande,
            $donnees,
            [
                'RSA_KEY_DIR' => (string) config('chiffrement.dossier'),
                'RSA_KEY_PASSPHRASE' => (string) config('chiffrement.passphrase'),
            ]
        );
    }
}