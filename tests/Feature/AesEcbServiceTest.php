<?php

namespace Tests\Feature;

use App\Exceptions\ChiffrementException;
use App\Services\AesEcbService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UtiliseDesClesDeTest;
use Tests\TestCase;

class AesEcbServiceTest extends TestCase
{
    use UtiliseDesClesDeTest;

    private AesEcbService $aes;

    protected function setUp(): void
    {
        parent::setUp();

        $this->preparerCles();
        $this->aes = app(AesEcbService::class);
    }

    public function test_un_texte_chiffre_puis_dechiffre_est_identique(): void
    {
        $texte = "Coryza infectieuse suspectée — é à ç 🐔\nligne 2";

        $paquet = $this->aes->chiffrer($texte);

        $this->assertSame($texte, $this->aes->dechiffrer($paquet));
        $this->assertStringNotContainsString('Coryza', $paquet);
        $this->assertSame(2, json_decode($paquet, true)['v']);
    }

    #[DataProvider('textesLimites')]
    public function test_les_longueurs_limites_sont_restituees_a_l_identique(string $texte): void
    {
        $this->assertSame($texte, $this->aes->dechiffrer($this->aes->chiffrer($texte)));
    }

    public static function textesLimites(): array
    {
        return [
            'vide' => [''],
            '15 octets' => [str_repeat('a', 15)],
            '16 octets' => [str_repeat('a', 16)],
            '17 octets' => [str_repeat('a', 17)],
            'se termine par un octet nul' => ["abc\0\0"],
            'long' => [str_repeat('Observation sanitaire. ', 400)],
        ];
    }

    public function test_le_resultat_est_identique_a_openssl(): void
    {
        $texte = 'Bonjour tout le monde!';
        $cle = hex2bin(self::CLE_AES_TEST);

        $attendu = openssl_encrypt($texte, 'aes-128-ecb', $cle, OPENSSL_RAW_DATA);
        $paquet = json_decode($this->aes->chiffrer($texte), true);

        $this->assertSame(base64_encode($attendu), $paquet['cf']);
    }

    public function test_limite_ecb_deux_blocs_identiques_donnent_deux_blocs_chiffres_identiques(): void
    {
        $paquet = json_decode($this->aes->chiffrer(str_repeat('A', 16) . str_repeat('A', 16)), true);
        $octets = base64_decode($paquet['cf']);

        $this->assertSame(substr($octets, 0, 16), substr($octets, 16, 16));
    }

    public function test_une_mauvaise_cle_ne_restitue_pas_le_texte(): void
    {
        $paquet = $this->aes->chiffrer('Coryza infectieuse');
        config(['chiffrement.aes.cle' => 'ffeeddccbbaa99887766554433221100']);

        try {
            $this->assertNotSame('Coryza infectieuse', $this->aes->dechiffrer($paquet));
        } catch (ChiffrementException) {
            $this->addToAssertionCount(1); // bourrage invalide : cas le plus fréquent
        }
    }

    #[DataProvider('clesInvalides')]
    public function test_une_cle_absente_ou_invalide_leve_une_exception(?string $cle): void
    {
        config(['chiffrement.aes.cle' => $cle]);

        $this->assertFalse($this->aes->cleConfiguree());
        $this->expectException(ChiffrementException::class);

        $this->aes->chiffrer('texte');
    }

    public static function clesInvalides(): array
    {
        return [[null], [''], ['trop-court'], [str_repeat('0', 31)], [str_repeat('g', 32)], [str_repeat('0', 64)]];
    }

    #[DataProvider('paquetsInvalides')]
    public function test_un_paquet_invalide_leve_une_exception(string $paquet): void
    {
        $this->expectException(ChiffrementException::class);

        $this->aes->dechiffrer($paquet);
    }

    public static function paquetsInvalides(): array
    {
        return [
            'pas du json' => ['n\'importe quoi'],
            'mauvaise version' => ['{"v":1,"cf":"AAAA"}'],
            'sans chiffré' => ['{"v":2}'],
            'base64 invalide' => ['{"v":2,"cf":"!!!"}'],
            'longueur non multiple de 16' => ['{"v":2,"cf":"' . base64_encode('court') . '"}'],
            'vide' => ['{"v":2,"cf":""}'],
        ];
    }

    public function test_un_chiffre_altere_est_le_plus_souvent_refuse_mais_ecb_n_authentifie_pas(): void
    {
        $paquet = json_decode($this->aes->chiffrer(str_repeat('A', 16) . str_repeat('B', 16)), true);
        $octets = base64_decode($paquet['cf']);

        // Permuter deux blocs complets passe sans erreur : ECB ne détecte pas la modification.
        $permute = substr($octets, 16, 16) . substr($octets, 0, 16) . substr($octets, 32);
        $paquet['cf'] = base64_encode($permute);

        $this->assertSame(str_repeat('B', 16) . str_repeat('A', 16), $this->aes->dechiffrer(json_encode($paquet)));
    }

    public function test_la_commande_genere_une_cle_valide_sans_rien_ecrire(): void
    {
        $this->artisan('chiffrement:generer-cle')->expectsOutputToContain('AES_KEY=')->assertSuccessful();
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', AesEcbService::genererCle());
        $this->assertNotSame(AesEcbService::genererCle(), AesEcbService::genererCle());
    }
}
