<?php

namespace Tests\Feature;

use App\Models\BandeElevage;
use App\Models\DistributionAliment;
use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\MouvementStock;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DistributionTest extends TestCase
{
    use DatabaseTransactions;

    private Exploitation $ferme;
    private User $responsable;
    private User $agent;
    private BandeElevage $bande;
    private Intrant $intrant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ferme = Exploitation::factory()->create();
        $this->responsable = User::factory()->responsable()->create(['exploitation_id' => $this->ferme->id]);
        $this->agent = User::factory()->agent()->create(['exploitation_id' => $this->ferme->id]);
        $this->bande = $this->creerBande(['code' => 'B-COURS']);
        $this->intrant = $this->creerIntrant();
    }

    private function jour(int $decalage): string
    {
        return now()->addDays($decalage)->toDateString();
    }

    private function creerBande(array $surcharge = []): BandeElevage
    {
        return BandeElevage::factory()->create(array_merge([
            'exploitation_id' => $this->ferme->id,
            'statut' => 'en_cours',
            'effectif_initial' => 500,
            'date_debut' => $this->jour(-30),
            'date_fin_prevue' => $this->jour(30),
        ], $surcharge));
    }

    private function creerIntrant(array $surcharge = []): Intrant
    {
        return Intrant::factory()->create(array_merge([
            'exploitation_id' => $this->ferme->id,
            'nom' => 'Mais concasse',
            'categorie' => 'aliment',
            'unite' => 'kg',
            'stock_actuel' => 100,
            'seuil_critique' => 10,
            'actif' => true,
        ], $surcharge));
    }

    private function donnees(array $surcharge = []): array
    {
        return array_merge([
            'bande_id' => $this->bande->id,
            'intrant_id' => $this->intrant->id,
            'date_distribution' => $this->jour(-1),
            'quantite' => 25,
            'observation' => 'Distribution matin',
        ], $surcharge);
    }

    public function test_un_agent_enregistre_une_distribution_et_la_sortie_de_stock_associee(): void
    {
        $autre = Exploitation::factory()->create();

        $this->actingAs($this->agent)
            ->post('/distributions', $this->donnees(['exploitation_id' => $autre->id, 'user_id' => 999]))
            ->assertRedirect('/distributions');

        $distribution = DistributionAliment::firstOrFail();
        $this->assertSame($this->ferme->id, $distribution->exploitation_id);
        $this->assertSame($this->agent->id, $distribution->user_id);
        $this->assertSame($this->bande->id, $distribution->bande_id);
        $this->assertSame('25.000', $distribution->quantite);

        $mouvement = MouvementStock::where('distribution_id', $distribution->id)->firstOrFail();
        $this->assertSame('sortie', $mouvement->type);
        $this->assertSame($this->intrant->id, $mouvement->intrant_id);
        $this->assertSame('25.000', $mouvement->quantite);
        $this->assertSame($this->agent->id, $mouvement->user_id);
        $this->assertSame('Distribution bande B-COURS', $mouvement->motif);

        $this->assertSame('75.000', $this->intrant->fresh()->stock_actuel);
    }

    public function test_un_responsable_enregistre_une_distribution(): void
    {
        $this->actingAs($this->responsable)
            ->post('/distributions', $this->donnees(['quantite' => 12.5]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('distributions_aliment', ['user_id' => $this->responsable->id, 'quantite' => '12.500']);
        $this->assertSame('87.500', $this->intrant->fresh()->stock_actuel);
    }

    public function test_une_quantite_superieure_au_stock_est_refusee_sans_aucune_trace(): void
    {
        $this->actingAs($this->agent);

        $this->post('/distributions', $this->donnees(['quantite' => 100.001]))->assertSessionHasErrors('quantite');

        $this->assertDatabaseCount('distributions_aliment', 0);
        $this->assertDatabaseCount('mouvements_stock', 0);
        $this->assertSame('100.000', $this->intrant->fresh()->stock_actuel);

        $this->post('/distributions', $this->donnees(['quantite' => 100]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('distributions_aliment', 1);
        $this->assertSame('0.000', $this->intrant->fresh()->stock_actuel);
    }

    public function test_les_cinq_derniers_sacs_ne_peuvent_etre_distribues_qu_une_fois(): void
    {
        $sacs = $this->creerIntrant(['nom' => 'Sacs de mais', 'unite' => 'sac', 'stock_actuel' => 5]);

        $this->actingAs($this->agent);

        $this->post('/distributions', $this->donnees(['intrant_id' => $sacs->id, 'quantite' => 5]))
            ->assertSessionHasNoErrors();
        $this->post('/distributions', $this->donnees(['intrant_id' => $sacs->id, 'quantite' => 5]))
            ->assertSessionHasErrors('quantite');

        $this->assertDatabaseCount('distributions_aliment', 1);
        $this->assertDatabaseCount('mouvements_stock', 1);
        $this->assertSame('0.000', $sacs->fresh()->stock_actuel);
    }

    public function test_un_intrant_qui_n_est_pas_un_aliment_est_refuse(): void
    {
        $vaccin = $this->creerIntrant(['nom' => 'Vaccin Newcastle', 'categorie' => 'vaccin', 'unite' => 'dose']);

        $this->actingAs($this->agent)
            ->post('/distributions', $this->donnees(['intrant_id' => $vaccin->id]))
            ->assertSessionHasErrors('intrant_id');

        $this->assertDatabaseCount('distributions_aliment', 0);
        $this->assertDatabaseCount('mouvements_stock', 0);
        $this->assertSame('100.000', $vaccin->fresh()->stock_actuel);
    }

    public function test_un_intrant_inactif_est_refuse_sans_trace(): void
    {
        $inactif = $this->creerIntrant(['nom' => 'Soja inactif', 'actif' => false]);

        $this->actingAs($this->agent)
            ->post('/distributions', $this->donnees(['intrant_id' => $inactif->id]))
            ->assertSessionHasErrors('intrant_id');

        $this->assertDatabaseCount('distributions_aliment', 0);
        $this->assertDatabaseCount('mouvements_stock', 0);
        $this->assertSame('100.000', $inactif->fresh()->stock_actuel);
    }

    public function test_une_bande_non_en_cours_est_refusee(): void
    {
        $this->actingAs($this->agent);

        foreach (['planifiee', 'terminee', 'annulee'] as $statut) {
            $bande = $this->creerBande(['statut' => $statut]);

            $this->post('/distributions', $this->donnees(['bande_id' => $bande->id]))
                ->assertSessionHasErrors('bande_id');
        }

        $this->assertDatabaseCount('distributions_aliment', 0);
        $this->assertSame('100.000', $this->intrant->fresh()->stock_actuel);
    }

    public function test_une_bande_ou_un_intrant_d_une_autre_ferme_est_refuse(): void
    {
        $autre = Exploitation::factory()->create();
        $bandeEtrangere = BandeElevage::factory()->create(['exploitation_id' => $autre->id, 'statut' => 'en_cours']);
        $intrantEtranger = Intrant::factory()->create([
            'exploitation_id' => $autre->id,
            'categorie' => 'aliment',
            'stock_actuel' => 100,
        ]);

        $this->actingAs($this->agent);

        $this->post('/distributions', $this->donnees(['bande_id' => $bandeEtrangere->id]))
            ->assertSessionHasErrors('bande_id');
        $this->post('/distributions', $this->donnees(['intrant_id' => $intrantEtranger->id]))
            ->assertSessionHasErrors('intrant_id');

        $this->assertDatabaseCount('distributions_aliment', 0);
        $this->assertSame('100.000', Intrant::withoutGlobalScopes()->find($intrantEtranger->id)->stock_actuel);
    }

    public function test_la_date_doit_etre_dans_la_periode_de_la_bande(): void
    {
        $this->actingAs($this->agent);

        $this->post('/distributions', $this->donnees(['date_distribution' => $this->jour(1), 'quantite' => 10]))
            ->assertSessionHasErrors('date_distribution');
        $this->post('/distributions', $this->donnees(['date_distribution' => $this->jour(-31), 'quantite' => 10]))
            ->assertSessionHasErrors('date_distribution');

        $this->assertDatabaseCount('distributions_aliment', 0);
        $this->assertSame('100.000', $this->intrant->fresh()->stock_actuel);

        $this->post('/distributions', $this->donnees(['date_distribution' => $this->jour(-30), 'quantite' => 10]))
            ->assertSessionHasNoErrors();
        $this->post('/distributions', $this->donnees(['date_distribution' => $this->jour(0), 'quantite' => 10]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('distributions_aliment', 2);
        $this->assertSame('80.000', $this->intrant->fresh()->stock_actuel);
    }

    public function test_des_donnees_invalides_sont_refusees(): void
    {
        $this->actingAs($this->agent);

        foreach ([0, -1, 1.2345, 1000001, 'abc'] as $quantite) {
            $this->post('/distributions', $this->donnees(['quantite' => $quantite]))
                ->assertSessionHasErrors('quantite');
        }

        $this->post('/distributions', $this->donnees(['date_distribution' => 'pas-une-date']))
            ->assertSessionHasErrors('date_distribution');
        $this->post('/distributions', $this->donnees(['observation' => str_repeat('a', 1001)]))
            ->assertSessionHasErrors('observation');
        $this->post('/distributions', [])
            ->assertSessionHasErrors(['bande_id', 'intrant_id', 'date_distribution', 'quantite']);

        $this->assertDatabaseCount('distributions_aliment', 0);
        $this->assertDatabaseCount('mouvements_stock', 0);
        $this->assertSame('100.000', $this->intrant->fresh()->stock_actuel);
    }

    public function test_un_echec_du_stock_annule_la_distribution(): void
    {
        $this->app->instance(StockService::class, new class extends StockService {
            public function sortie(
                User $acteur,
                Intrant $intrant,
                string|int|float $quantite,
                ?string $motif = null,
                ?int $distributionId = null
            ): MouvementStock {
                throw new \RuntimeException('echec stock');
            }
        });

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($this->agent)->post('/distributions', $this->donnees());
            $this->fail('Une exception etait attendue.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('echec stock', $exception->getMessage());
        }

        $this->assertDatabaseCount('distributions_aliment', 0);
        $this->assertDatabaseCount('mouvements_stock', 0);
        $this->assertSame('100.000', $this->intrant->fresh()->stock_actuel);
    }

    public function test_un_mouvement_ne_peut_etre_lie_qu_a_une_seule_distribution(): void
    {
        $this->actingAs($this->agent)->post('/distributions', $this->donnees());
        $distribution = DistributionAliment::firstOrFail();

        try {
            DB::table('mouvements_stock')->insert([
                'exploitation_id' => $this->ferme->id,
                'intrant_id' => $this->intrant->id,
                'user_id' => $this->agent->id,
                'type' => 'sortie',
                'quantite' => 1,
                'distribution_id' => $distribution->id,
            ]);
            $this->fail('La contrainte d\'unicite aurait du refuser le second mouvement.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('mouvements_stock_distribution_id_unique', $exception->getMessage());
        }

        $this->assertSame(1, MouvementStock::where('distribution_id', $distribution->id)->count());
    }

    public function test_une_distribution_n_est_ni_modifiable_ni_supprimable(): void
    {
        $this->actingAs($this->responsable)->post('/distributions', $this->donnees());
        $distribution = DistributionAliment::firstOrFail();

        $this->assertContains($this->put("/distributions/{$distribution->id}", ['quantite' => 1])->getStatusCode(), [404, 405]);
        $this->assertContains($this->delete("/distributions/{$distribution->id}")->getStatusCode(), [404, 405]);
        $this->assertContains($this->get("/distributions/{$distribution->id}/modifier")->getStatusCode(), [404, 405]);

        $this->assertDatabaseCount('distributions_aliment', 1);
        $this->assertSame('25.000', $distribution->fresh()->quantite);
    }

    public function test_un_admin_n_a_pas_acces(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/distributions')->assertForbidden();
        $this->get('/distributions/creer')->assertForbidden();
        $this->post('/distributions', $this->donnees())->assertForbidden();

        $this->assertDatabaseCount('distributions_aliment', 0);
        $this->assertSame('100.000', $this->intrant->fresh()->stock_actuel);
    }

    public function test_une_ferme_inactive_ne_peut_pas_enregistrer_de_distribution(): void
    {
        $this->ferme->update(['statut' => 'inactive']);

        $this->actingAs($this->agent);

        $this->get('/distributions')->assertOk();
        $this->post('/distributions', $this->donnees())->assertSessionHas('erreur');

        $this->assertDatabaseCount('distributions_aliment', 0);
        $this->assertSame('100.000', $this->intrant->fresh()->stock_actuel);
    }

    public function test_la_liste_est_filtree_et_isolee_par_ferme(): void
    {
        $seconde = $this->creerBande(['code' => 'B-BETA']);
        $soja = $this->creerIntrant(['nom' => 'Soja']);
        $autre = Exploitation::factory()->create();

        DistributionAliment::factory()->create([
            'exploitation_id' => $this->ferme->id,
            'bande_id' => $this->bande->id,
            'intrant_id' => $this->intrant->id,
            'user_id' => $this->agent->id,
            'date_distribution' => $this->jour(-5),
            'quantite' => 10,
            'observation' => 'Distribution matin',
        ]);
        DistributionAliment::factory()->create([
            'exploitation_id' => $this->ferme->id,
            'bande_id' => $seconde->id,
            'intrant_id' => $soja->id,
            'user_id' => $this->agent->id,
            'date_distribution' => $this->jour(-1),
            'quantite' => 20,
            'observation' => 'Distribution soir',
        ]);
        DistributionAliment::factory()->create([
            'exploitation_id' => $autre->id,
            'observation' => 'Observation etrangere',
        ]);

        $this->actingAs($this->agent);

        $this->get('/distributions')
            ->assertOk()
            ->assertSee('Distribution matin')
            ->assertSee('Distribution soir')
            ->assertDontSee('Observation etrangere');

        $this->get('/distributions?bande=' . $this->bande->id)
            ->assertOk()
            ->assertSee('Distribution matin')
            ->assertDontSee('Distribution soir');

        $this->get('/distributions?intrant=' . $soja->id)
            ->assertOk()
            ->assertSee('Distribution soir')
            ->assertDontSee('Distribution matin');

        $this->get('/distributions?du=' . $this->jour(-2))
            ->assertOk()
            ->assertSee('Distribution soir')
            ->assertDontSee('Distribution matin');
    }

    public function test_le_formulaire_ne_propose_que_les_bandes_en_cours_et_les_aliments_actifs(): void
    {
        $this->creerBande(['code' => 'B-PLAN', 'statut' => 'planifiee']);
        $this->creerBande(['code' => 'B-FIN', 'statut' => 'terminee', 'date_fin_reelle' => $this->jour(-1)]);
        $this->creerIntrant(['nom' => 'Vaccin Newcastle', 'categorie' => 'vaccin', 'unite' => 'dose']);
        $this->creerIntrant(['nom' => 'Soja inactif', 'actif' => false]);

        $this->actingAs($this->agent)
            ->get('/distributions/creer')
            ->assertOk()
            ->assertSee('B-COURS')
            ->assertSee('Mais concasse')
            ->assertDontSee('B-PLAN')
            ->assertDontSee('B-FIN')
            ->assertDontSee('Vaccin Newcastle')
            ->assertDontSee('Soja inactif');
    }
}