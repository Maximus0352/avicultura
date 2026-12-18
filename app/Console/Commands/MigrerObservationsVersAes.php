<?php

namespace App\Console\Commands;

use App\Exceptions\ChiffrementException;
use App\Models\ObservationSanitaire;
use App\Services\AesEcbService;
use App\Services\RsaService;
use Illuminate\Console\Command;

class MigrerObservationsVersAes extends Command
{
    protected $signature = 'chiffrement:migrer-observations {--dry-run : Vérifie sans rien écrire}';

    protected $description = 'Déchiffre les observations RSA (v1) et les rechiffre en AES-128-ECB (v2), sans rien supprimer';

    public function handle(AesEcbService $aes, RsaService $rsa): int
    {
        if (! $aes->cleConfiguree()) {
            $this->error('AES_KEY est absente ou invalide : lancez d\'abord php artisan chiffrement:generer-cle.');

            return self::FAILURE;
        }

        $sec = (bool) $this->option('dry-run');
        $migrees = $deja = $echecs = 0;

        ObservationSanitaire::query()->orderBy('id')->each(function (ObservationSanitaire $observation) use ($aes, $rsa, $sec, &$migrees, &$deja, &$echecs) {
            if (AesEcbService::estAuFormatAes($observation->contenu_chiffre)) {
                $deja++;

                return;
            }

            $contexte = $observation->exploitation_id . '|' . $observation->bande_id;

            try {
                $texte = $rsa->dechiffrer($observation->contenu_chiffre, $contexte);
                $nouveau = $aes->chiffrer($texte, $contexte);

                // Contrôle avant écriture : l'ancienne valeur n'est remplacée que si l'aller-retour est exact.
                if ($aes->dechiffrer($nouveau, $contexte) !== $texte) {
                    throw new ChiffrementException('Aller-retour AES différent du texte initial.');
                }

                if (! $sec) {
                    $observation->forceFill(['contenu_chiffre' => $nouveau])->save();
                }
                $migrees++;
            } catch (ChiffrementException) {
                $echecs++;
                $this->error("Observation #{$observation->id} : migration impossible, donnée laissée intacte.");
            }
        });

        $this->info(($sec ? '[simulation] ' : '') . "Migrées : {$migrees} · déjà en AES : {$deja} · échecs : {$echecs}");

        return $echecs > 0 ? self::FAILURE : self::SUCCESS;
    }
}
