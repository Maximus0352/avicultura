<?php

namespace Tests\Feature;

use App\Exceptions\ChiffrementException;
use App\Services\RsaService;
use Tests\Concerns\UtiliseDesClesDeTest;
use Tests\TestCase;

class RsaServiceTest extends TestCase
{
    use UtiliseDesClesDeTest;

    private RsaService $rsa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->preparerCles();
        $this->rsa = app(RsaService::class);
    }

    private function dossierNeuf(): string
    {
        return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'avicultura_cles_' . uniqid();
    }

    public function test_un_texte_chiffre_puis_dechiffre_est_identique(): void
    {
        $texte = "Coryza infectieuse détectée : 12 sujets, œdème à surveiller.\nSuite demain.";

        $paquet = $this->rsa->chiffrer($texte, '1|2');

        $this->assertSame($texte, $this->rsa->dechiffrer($paquet, '1|2'));
    }

    public function test_deux_chiffrements_du_meme_texte_sont_differents(): void
    {
        $a = $this->rsa->chiffrer('Coryza infectieuse', '1|2');
        $b = $this->rsa->chiffrer('Coryza infectieuse', '1|2');

        $this->assertNotSame($a, $b);
        $this->assertNotSame(json_decode($a, true)['ck'], json_decode($b, true)['ck']);
        $this->assertNotSame(json_decode($a, true)['n'], json_decode($b, true)['n']);
    }

    public function test_le_paquet_ne_contient_pas_le_texte_et_respecte_le_format(): void
    {
        $paquet = $this->rsa->chiffrer('Coryza infectieuse', '1|2');
        $donnees = json_decode($paquet, true);

        $this->assertStringNotContainsString('Coryza', $paquet);
        $this->assertEqualsCanonicalizing(['v', 'ck', 'n', 'cf'], array_keys($donnees));
        $this->assertSame(1, $donnees['v']);
        $this->assertSame(256, strlen(base64_decode($donnees['ck'])));
        $this->assertSame(12, strlen(base64_decode($donnees['n'])));
    }

    public function test_un_contexte_different_refuse_le_dechiffrement(): void
    {
        $paquet = $this->rsa->chiffrer('Coryza infectieuse', '1|2');

        $this->expectException(ChiffrementException::class);

        $this->rsa->dechiffrer($paquet, '1|3');
    }

    public function test_un_paquet_altere_est_refuse(): void
    {
        $donnees = json_decode($this->rsa->chiffrer('Coryza infectieuse', '1|2'), true);
        $octets = base64_decode($donnees['cf']);
        $octets[0] = chr(ord($octets[0]) ^ 1);
        $donnees['cf'] = base64_encode($octets);

        $this->expectException(ChiffrementException::class);

        $this->rsa->dechiffrer(json_encode($donnees), '1|2');
    }

    public function test_une_mauvaise_passphrase_empeche_le_dechiffrement(): void
    {
        $paquet = $this->rsa->chiffrer('Coryza infectieuse', '1|2');

        config(['chiffrement.passphrase' => 'une-autre-phrase-2026']);

        $this->expectException(ChiffrementException::class);

        $this->rsa->dechiffrer($paquet, '1|2');
    }

    public function test_un_long_texte_est_chiffre_malgre_la_limite_de_rsa(): void
    {
        $texte = str_repeat('Observation sanitaire détaillée. ', 150);

        $this->assertGreaterThan(190, strlen($texte));
        $this->assertSame($texte, $this->rsa->dechiffrer($this->rsa->chiffrer($texte, '1|2'), '1|2'));
    }

    public function test_la_cle_privee_est_chiffree_par_passphrase(): void
    {
        $dossier = config('chiffrement.dossier');

        $this->assertStringStartsWith('-----BEGIN ENCRYPTED PRIVATE KEY-----', file_get_contents($dossier . DIRECTORY_SEPARATOR . 'private.pem'));
        $this->assertStringStartsWith('-----BEGIN PUBLIC KEY-----', file_get_contents($dossier . DIRECTORY_SEPARATOR . 'public.pem'));
    }

    public function test_des_cles_absentes_levent_une_exception(): void
    {
        config(['chiffrement.dossier' => $this->dossierNeuf()]);

        $this->expectException(ChiffrementException::class);

        $this->rsa->chiffrer('Coryza infectieuse', '1|2');
    }

    public function test_une_passphrase_trop_courte_empeche_la_generation(): void
    {
        $dossier = $this->dossierNeuf();
        config(['chiffrement.dossier' => $dossier, 'chiffrement.passphrase' => 'court']);

        try {
            $this->rsa->genererCles();
            $this->fail('Une exception etait attendue.');
        } catch (ChiffrementException) {
            $this->assertFileDoesNotExist($dossier . DIRECTORY_SEPARATOR . 'private.pem');
        }
    }

    public function test_la_commande_ne_remplace_pas_des_cles_existantes_sans_force(): void
    {
        $dossier = $this->dossierNeuf();
        config(['chiffrement.dossier' => $dossier]);

        $this->artisan('chiffrement:generer-cles')->assertSuccessful();
        $avant = file_get_contents($dossier . DIRECTORY_SEPARATOR . 'private.pem');

        $this->artisan('chiffrement:generer-cles')->assertFailed();
        $this->assertSame($avant, file_get_contents($dossier . DIRECTORY_SEPARATOR . 'private.pem'));

        $this->artisan('chiffrement:generer-cles', ['--force' => true])->assertSuccessful();
        $this->assertNotSame($avant, file_get_contents($dossier . DIRECTORY_SEPARATOR . 'private.pem'));
    }
}