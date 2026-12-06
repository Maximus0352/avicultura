<?php

namespace App\Console\Commands;

use App\Exceptions\ChiffrementException;
use App\Services\RsaService;
use Illuminate\Console\Command;

class GenererClesChiffrement extends Command
{
    protected $signature = 'chiffrement:generer-cles {--force : Écrase des clés existantes}';

    protected $description = 'Génère la paire RSA-2048 des observations sanitaires';

    public function handle(RsaService $rsa): int
    {
        if ($rsa->clesExistent() && ! $this->option('force')) {
            $this->error('Des clés existent déjà : les régénérer rendrait les observations existantes illisibles. Utilisez --force en connaissance de cause.');

            return self::FAILURE;
        }

        try {
            $rsa->genererCles();
        } catch (ChiffrementException $exception) {
            $this->error($exception->getMessage() . ' Vérifiez RSA_KEY_PASSPHRASE (12 caractères minimum) et RSA_PYTHON.');

            return self::FAILURE;
        }

        $this->info('Paire RSA-2048 générée dans ' . config('chiffrement.dossier'));
        $this->line('La clé privée est protégée par la passphrase RSA_KEY_PASSPHRASE. Sauvegardez-la hors du dépôt.');

        return self::SUCCESS;
    }
}