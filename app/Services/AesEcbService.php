<?php

namespace App\Services;

use App\Exceptions\ChiffrementException;
use App\Services\Concerns\ExecuteUnScriptPython;
use Illuminate\Support\Arr;

/**
 * Chiffrement AES-128 en mode ECB (crypto/aes_ecb.py), bourrage PKCS#7.
 *
 * Limites du mode ECB : pas d'authentification (une modification du chiffré n'est
 * pas détectée de façon fiable) et deux blocs de 16 octets identiques donnent deux
 * blocs chiffrés identiques. Le paramètre $contexte est conservé pour la compatibilité
 * avec l'ancienne API RSA/GCM, mais ECB ne peut pas le lier au chiffré : il est ignoré.
 */
class AesEcbService
{
    use ExecuteUnScriptPython;

    public const VERSION = 2;

    public function chiffrer(string $texte, string $contexte = ''): string
    {
        $resultat = $this->executer('chiffrer', ['texte' => $texte]);

        return json_encode(Arr::only($resultat, ['v', 'cf']));
    }

    public function dechiffrer(string $paquet, string $contexte = ''): string
    {
        $donnees = json_decode($paquet, true);

        if (! is_array($donnees) || ($donnees['v'] ?? null) !== self::VERSION || ! isset($donnees['cf'])) {
            throw new ChiffrementException('Paquet chiffré invalide.');
        }

        $resultat = $this->executer('dechiffrer', Arr::only($donnees, ['v', 'cf']));

        return (string) ($resultat['texte'] ?? '');
    }

    /** Vrai si le paquet est au nouveau format (v2) et non à l'ancien format RSA (v1). */
    public static function estAuFormatAes(string $paquet): bool
    {
        $donnees = json_decode($paquet, true);

        return is_array($donnees) && ($donnees['v'] ?? null) === self::VERSION;
    }

    public function cleConfiguree(): bool
    {
        return (bool) preg_match('/^[0-9a-fA-F]{32}$/', (string) config('chiffrement.aes.cle'));
    }

    /** Génère une clé AES-128 aléatoire (32 caractères hexadécimaux). */
    public static function genererCle(): string
    {
        return bin2hex(random_bytes(16));
    }

    private function executer(string $commande, array $donnees): array
    {
        return $this->executerScript(
            (string) config('chiffrement.aes.script'),
            $commande,
            $donnees,
            ['AES_KEY' => (string) config('chiffrement.aes.cle')]
        );
    }
}
