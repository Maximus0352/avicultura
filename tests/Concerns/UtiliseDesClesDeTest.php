<?php

namespace Tests\Concerns;

use App\Services\RsaService;

trait UtiliseDesClesDeTest
{
    protected function preparerCles(): void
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