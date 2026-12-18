<?php

namespace Tests\Concerns;

use App\Services\RsaService;

trait UtiliseDesClesDeTest
{
    public const CLE_AES_TEST = '000102030405060708090a0b0c0d0e0f';

    /** Clé AES-128 de test : le chiffrement courant des observations. */
    protected function preparerCles(): void
    {
        config(['chiffrement.aes.cle' => self::CLE_AES_TEST]);
    }

    /** Paire RSA de test : uniquement pour les tests de l'ancien format (migration). */
    protected function preparerClesRsaHeritage(): void
    {
        $dossier = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'avicultura_cles_test';

        config([
            'chiffrement.dossier' => $dossier,
            'chiffrement.passphrase' => 'phrase-secrete-de-test-2026',
        ]);

        if (! is_file($dossier . DIRECTORY_SEPARATOR . 'private.pem')) {
            app(RsaService::class)->genererCles();
        }
    }
}
