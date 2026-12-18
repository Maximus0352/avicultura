<?php

namespace App\Console\Commands;

use App\Services\AesEcbService;
use Illuminate\Console\Command;

class GenererCleChiffrement extends Command
{
    protected $signature = 'chiffrement:generer-cle';

    protected $description = 'Génère une clé AES-128 aléatoire pour AES_KEY (affichée, jamais écrite sur disque)';

    public function handle(): int
    {
        $this->line('AES_KEY=' . AesEcbService::genererCle());
        $this->newLine();
        $this->warn('Copiez cette ligne dans .env et sauvegardez la clé hors du dépôt : sans elle, les observations sont illisibles.');
        $this->warn('Ne régénérez pas la clé tant que des observations existent : elles deviendraient illisibles.');

        return self::SUCCESS;
    }
}
