<?php

namespace Tests\Feature;

use App\Models\BandeElevage;
use App\Models\Exploitation;
use App\Models\ObservationSanitaire;
use App\Models\User;
use App\Services\ObservationSanitaireService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\UtiliseDesClesDeTest;
use Tests\TestCase;

class ObservationSanitaireTest extends TestCase
{
    use DatabaseTransactions;
    use UtiliseDesClesDeTest;

    private const TEXTE = 'Coryza infectieuse suspectée sur le lot';

    private Exploitation $ferme;
    private User $responsable;
    private User $agent;
    private BandeElevage $bande;

    protected function setUp(): void
    {
        parent::setUp();

        $this->preparerCles();

        $this->ferme = Exploitation::factory()->create();
        $this->responsable = User::factory()->responsable()->create(['exploitation_id' => $this->ferme->id]);
        $this->agent = User::factory()->agent()->create(['exploitation_id' => $this->ferme->id, 'nom' => 'Agent Alpha']);
        $this->bande = $this->creerBande('B-ALPHA');
    }

    private function jour(int $decalage): string
    {
        return now()->addDays($decalage)->toDateString();
    }

    private function creerBande(string $code, string $statut = 'en_cours'): BandeElevage
    {
        return BandeElevage::factory()->create([
            'exploitation_id' => $this->ferme->id,
            'code' => $code,
            'statut' => $statut,
            'date_debut' => $this->jour(-30),
            'date_fin_prevue' => $this->jour(30),
        ]);
    }

    private function donnees(array $surcharge = []): array
    {
        return array_merge([
            'bande_id' => $this->bande->id,
            'date_observation' => $this->jour(-1),
            'contenu_observation' => self::TEXTE,
        ], $surcharge);
    }

    private function observation(User $auteur, ?BandeElevage $bande = null, string $texte = self::TEXTE): ObservationSanitaire
    {
        return app(ObservationSanitaireService::class)->creer($auteur, $this->donnees([
            'bande_id' => ($bande ?? $this->bande)->id,
            'contenu_observation' => $texte,
        ]));
    }

    public function test_un_agent_enregistre_une_observation_chiffree(): void
    {
        $autre = Exploitation::factory()->create();

        $this->actingAs($this->agent)
            ->post('/observations', $this->donnees(['exploitation_id' => $autre->id, 'user_id' => 999]))
            ->assertRedirect('/observations');

        $observation = ObservationSanitaire::firstOrFail();
        $this->assertSame($this->ferme->id, $observation->exploitation_id);
        $this->assertSame($this->agent->id, $observation->user_id);
        $this->assertStringNotContainsString('Coryza', $observation->contenu_chiffre);
        $this->assertIsArray(json_decode($observation->contenu_chiffre, true));
        $this->assertDatabaseMissing('observations_sanitaires', ['contenu_chiffre' => self::TEXTE]);
    }

    public function test_le_responsable_lit_le_contenu_dechiffre(): void
    {
        $observation = $this->observation($this->agent);

        $this->actingAs($this->responsable)
            ->get("/observations/{$observation->id}")
            ->assertOk()
            ->assertSee(self::TEXTE)
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_le_contenu_est_echappe_a_l_affichage(): void
    {
        $observation = $this->observation($this->agent, null, '<script>alert(1)</script> toux');

        $this->actingAs($this->responsable)
            ->get("/observations/{$observation->id}")
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_l_agent_auteur_lit_mais_pas_un_autre_agent(): void
    {
        $observation = $this->observation($this->agent);
        $autreAgent = User::factory()->agent()->create(['exploitation_id' => $this->ferme->id]);

        $this->actingAs($this->agent)->get("/observations/{$observation->id}")->assertOk()->assertSee(self::TEXTE);
        $this->actingAs($autreAgent)->get("/observations/{$observation->id}")->assertForbidden();
    }

    public function test_un_admin_ne_peut_ni_lister_ni_lire(): void
    {
        $observation = $this->observation($this->agent);

        $this->actingAs(User::factory()->admin()->create());

        $this->get('/observations')->assertForbidden();
        $this->get("/observations/{$observation->id}")->assertNotFound();
        $this->post('/observations', $this->donnees())->assertForbidden();
    }

    public function test_une_observation_d_une_autre_ferme_est_introuvable(): void
    {
        $observation = $this->observation($this->agent);
        $autre = Exploitation::factory()->create();
        $etranger = User::factory()->responsable()->create(['exploitation_id' => $autre->id]);

        $this->actingAs($etranger)->get("/observations/{$observation->id}")->assertNotFound();
    }

    public function test_une_bande_non_en_cours_ou_une_date_hors_periode_est_refusee(): void
    {
        $terminee = $this->creerBande('B-FIN', 'terminee');

        $this->actingAs($this->agent);

        $this->post('/observations', $this->donnees(['bande_id' => $terminee->id]))->assertSessionHasErrors('bande_id');
        $this->post('/observations', $this->donnees(['date_observation' => $this->jour(1)]))->assertSessionHasErrors('date_observation');
        $this->post('/observations', $this->donnees(['date_observation' => $this->jour(-31)]))->assertSessionHasErrors('date_observation');
        $this->post('/observations', $this->donnees(['contenu_observation' => 'ab']))->assertSessionHasErrors('contenu_observation');

        $this->assertDatabaseCount('observations_sanitaires', 0);
    }

    public function test_le_texte_clair_n_est_pas_remis_en_session_apres_une_erreur(): void
    {
        $this->actingAs($this->agent)
            ->post('/observations', $this->donnees(['date_observation' => $this->jour(5)]))
            ->assertSessionHasErrors('date_observation')
            ->assertSessionMissing('_old_input.contenu_observation');
    }

    public function test_chaque_lecture_est_journalisee_sans_le_contenu(): void
    {
        $observation = $this->observation($this->agent);

        Log::spy();

        $this->actingAs($this->responsable)->get("/observations/{$observation->id}")->assertOk();

        Log::shouldHaveReceived('info')
            ->withArgs(fn ($message, $contexte = []) => $message === 'Observation sanitaire dechiffree'
                && ($contexte['user_id'] ?? null) === $this->responsable->id
                && ($contexte['observation_id'] ?? null) === $observation->id
                && ! str_contains(json_encode($contexte), 'Coryza'))
            ->once();
    }

    public function test_limite_ecb_un_contenu_copie_vers_une_autre_bande_se_dechiffre(): void
    {
        // Limite connue du mode ECB : contrairement à l'ancien AES-GCM, le contexte
        // (exploitation|bande) n'est pas lié au chiffré, donc une copie n'est pas détectée.
        $a = $this->observation($this->agent);
        $b = $this->observation($this->agent, $this->creerBande('B-BETA'), 'Autre observation');

        DB::table('observations_sanitaires')->where('id', $b->id)->update(['contenu_chiffre' => $a->contenu_chiffre]);

        $this->actingAs($this->responsable)
            ->get("/observations/{$b->id}")
            ->assertOk()
            ->assertSee(self::TEXTE);
    }

    public function test_une_observation_au_format_rsa_reste_lisible(): void
    {
        $this->preparerClesRsaHeritage();
        $ancien = app(\App\Services\RsaService::class)->chiffrer(self::TEXTE, $this->ferme->id . '|' . $this->bande->id);
        $observation = $this->observation($this->agent);
        DB::table('observations_sanitaires')->where('id', $observation->id)->update(['contenu_chiffre' => $ancien]);

        $this->actingAs($this->responsable)
            ->get("/observations/{$observation->id}")
            ->assertOk()
            ->assertSee(self::TEXTE);
    }

    public function test_la_commande_migre_les_observations_rsa_vers_aes_sans_perte(): void
    {
        $this->preparerClesRsaHeritage();
        $contexte = $this->ferme->id . '|' . $this->bande->id;
        $ancien = app(\App\Services\RsaService::class)->chiffrer(self::TEXTE, $contexte);
        $observation = $this->observation($this->agent);
        DB::table('observations_sanitaires')->where('id', $observation->id)->update(['contenu_chiffre' => $ancien]);

        $this->artisan('chiffrement:migrer-observations', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame($ancien, $observation->fresh()->contenu_chiffre);

        $this->artisan('chiffrement:migrer-observations')->assertSuccessful();
        $migre = $observation->fresh()->contenu_chiffre;
        $this->assertTrue(\App\Services\AesEcbService::estAuFormatAes($migre));
        $this->assertSame(self::TEXTE, app(\App\Services\AesEcbService::class)->dechiffrer($migre, $contexte));

        // Relancer la commande ne change plus rien.
        $this->artisan('chiffrement:migrer-observations')->assertSuccessful();
        $this->assertSame($migre, $observation->fresh()->contenu_chiffre);
    }

    public function test_une_observation_illisible_est_laissee_intacte_par_la_migration(): void
    {
        $this->preparerClesRsaHeritage();
        $observation = $this->observation($this->agent);
        DB::table('observations_sanitaires')->where('id', $observation->id)->update(['contenu_chiffre' => '{"v":1,"ck":"x","n":"x","cf":"x"}']);

        $this->artisan('chiffrement:migrer-observations')->assertFailed();
        $this->assertSame('{"v":1,"ck":"x","n":"x","cf":"x"}', $observation->fresh()->contenu_chiffre);
    }

    public function test_les_listes_ne_montrent_jamais_le_contenu_et_l_agent_ne_voit_que_les_siennes(): void
    {
        $autreAgent = User::factory()->agent()->create(['exploitation_id' => $this->ferme->id, 'nom' => 'Agent Beta']);
        $this->observation($this->agent);
        $this->observation($autreAgent);

        $this->actingAs($this->responsable)
            ->get('/observations')
            ->assertOk()
            ->assertSee('Agent Alpha')
            ->assertSee('Agent Beta')
            ->assertDontSee('Coryza');

        $this->actingAs($this->agent)
            ->get('/observations')
            ->assertOk()
            ->assertSee('Agent Alpha')
            ->assertDontSee('Agent Beta');
    }

    public function test_une_ferme_inactive_ne_peut_pas_enregistrer(): void
    {
        $this->ferme->update(['statut' => 'inactive']);

        $this->actingAs($this->agent);

        $this->get('/observations')->assertOk();
        $this->post('/observations', $this->donnees())->assertSessionHas('erreur');
        $this->assertDatabaseCount('observations_sanitaires', 0);
    }

    public function test_un_chiffrement_indisponible_n_enregistre_rien(): void
    {
        config(['chiffrement.aes.cle' => null]);

        $this->actingAs($this->agent)
            ->post('/observations', $this->donnees())
            ->assertSessionHas('erreur');

        $this->assertDatabaseCount('observations_sanitaires', 0);
    }

    public function test_le_contenu_chiffre_n_est_jamais_serialise(): void
    {
        $observation = $this->observation($this->agent);

        $this->assertArrayNotHasKey('contenu_chiffre', $observation->toArray());
        $this->assertStringNotContainsString('Coryza', $observation->toJson());
    }
}