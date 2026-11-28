<?php

namespace Tests\Feature;

use App\Models\BandeElevage;
use App\Models\Exploitation;
use App\Models\HistoriqueModification;
use App\Models\Mortalite;
use App\Models\Pesee;
use App\Models\User;
use App\Services\HistoriqueService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PeseeTest extends TestCase
{
    use DatabaseTransactions;

    private Exploitation $ferme;
    private User $responsable;
    private User $agent;
    private BandeElevage $bande;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ferme = Exploitation::factory()->create();
        $this->responsable = User::factory()->responsable()->create(['exploitation_id' => $this->ferme->id]);
        $this->agent = User::factory()->agent()->create(['exploitation_id' => $this->ferme->id]);
        $this->bande = $this->creerBande();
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

    private function donnees(array $surcharge = []): array
    {
        return array_merge([
            'bande_id' => $this->bande->id,
            'date_pesee' => $this->jour(-1),
            'nombre_sujets' => 20,
            'poids_moyen' => 1.25,
            'observation' => 'RAS',
        ], $surcharge);
    }

    private function pesee(array $surcharge = []): Pesee
    {
        return Pesee::factory()->create(array_merge([
            'exploitation_id' => $this->ferme->id,
            'bande_id' => $this->bande->id,
            'user_id' => $this->agent->id,
            'date_pesee' => $this->jour(-5),
            'nombre_sujets' => 20,
            'poids_moyen' => 1.25,
            'observation' => null,
        ], $surcharge));
    }

    private function mortalite(int $quantite, int $jours): Mortalite
    {
        return Mortalite::factory()->create([
            'exploitation_id' => $this->ferme->id,
            'bande_id' => $this->bande->id,
            'quantite' => $quantite,
            'date_mortalite' => $this->jour($jours),
        ]);
    }

    public function test_un_agent_enregistre_une_pesee_dans_sa_ferme(): void
    {
        $autre = Exploitation::factory()->create();

        $this->actingAs($this->agent)
            ->post('/pesees', $this->donnees(['exploitation_id' => $autre->id, 'user_id' => 999]))
            ->assertRedirect('/pesees');

        $this->assertDatabaseHas('pesees', [
            'bande_id' => $this->bande->id,
            'nombre_sujets' => 20,
            'user_id' => $this->agent->id,
            'exploitation_id' => $this->ferme->id,
        ]);
    }

    public function test_un_responsable_enregistre_une_pesee(): void
    {
        $this->actingAs($this->responsable)
            ->post('/pesees', $this->donnees())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pesees', ['user_id' => $this->responsable->id, 'nombre_sujets' => 20]);
    }

    public function test_une_bande_non_en_cours_est_refusee(): void
    {
        $this->actingAs($this->agent);

        foreach (['planifiee', 'terminee', 'annulee'] as $statut) {
            $bande = $this->creerBande(['statut' => $statut]);

            $this->post('/pesees', $this->donnees(['bande_id' => $bande->id]))
                ->assertSessionHasErrors('bande_id');
        }

        $this->assertDatabaseCount('pesees', 0);
    }

    public function test_une_bande_d_une_autre_ferme_est_refusee(): void
    {
        $autre = Exploitation::factory()->create();
        $etrangere = BandeElevage::factory()->create(['exploitation_id' => $autre->id, 'statut' => 'en_cours']);

        $this->actingAs($this->agent)
            ->post('/pesees', $this->donnees(['bande_id' => $etrangere->id]))
            ->assertSessionHasErrors('bande_id');

        $this->assertDatabaseCount('pesees', 0);
    }

    public function test_la_date_doit_etre_dans_la_periode_de_la_bande(): void
    {
        $this->actingAs($this->agent);

        $this->post('/pesees', $this->donnees(['date_pesee' => $this->jour(1)]))
            ->assertSessionHasErrors('date_pesee');
        $this->post('/pesees', $this->donnees(['date_pesee' => $this->jour(-31)]))
            ->assertSessionHasErrors('date_pesee');
        $this->assertDatabaseCount('pesees', 0);

        $this->post('/pesees', $this->donnees(['date_pesee' => $this->jour(-30)]))->assertSessionHasNoErrors();
        $this->post('/pesees', $this->donnees(['date_pesee' => $this->jour(0)]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('pesees', 2);
    }

    public function test_le_nombre_de_sujets_ne_depasse_pas_l_effectif_vivant_a_la_date(): void
    {
        $this->mortalite(100, -3);

        $this->actingAs($this->agent);

        $this->post('/pesees', $this->donnees(['date_pesee' => $this->jour(-5), 'nombre_sujets' => 501]))
            ->assertSessionHasErrors('nombre_sujets');
        $this->post('/pesees', $this->donnees(['date_pesee' => $this->jour(-1), 'nombre_sujets' => 401]))
            ->assertSessionHasErrors('nombre_sujets');
        $this->assertDatabaseCount('pesees', 0);

        $this->post('/pesees', $this->donnees(['date_pesee' => $this->jour(-5), 'nombre_sujets' => 500]))
            ->assertSessionHasNoErrors();
        $this->post('/pesees', $this->donnees(['date_pesee' => $this->jour(-1), 'nombre_sujets' => 400]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('pesees', 2);
    }

    public function test_des_donnees_invalides_sont_refusees(): void
    {
        $this->actingAs($this->agent);

        foreach ([0, -1, 21, 1.2345] as $poids) {
            $this->post('/pesees', $this->donnees(['poids_moyen' => $poids]))
                ->assertSessionHasErrors('poids_moyen');
        }

        $this->post('/pesees', $this->donnees(['nombre_sujets' => 0]))->assertSessionHasErrors('nombre_sujets');
        $this->assertDatabaseCount('pesees', 0);
    }

    public function test_une_correction_est_historisee(): void
    {
        $pesee = $this->pesee();

        $this->actingAs($this->responsable)
            ->put("/pesees/{$pesee->id}", $this->donnees([
                'date_pesee' => $this->jour(-5),
                'nombre_sujets' => 25,
                'poids_moyen' => 1.4,
            ]))
            ->assertRedirect("/pesees/{$pesee->id}/modifier");

        $pesee->refresh();
        $this->assertSame(25, $pesee->nombre_sujets);
        $this->assertSame('1.400', $pesee->poids_moyen);
        $this->assertSame($this->agent->id, $pesee->user_id);

        $historique = HistoriqueModification::where('enregistrement_id', $pesee->id)->firstOrFail();
        $this->assertSame('pesees', $historique->table_concernee);
        $this->assertSame($this->responsable->id, $historique->user_id);
        $this->assertSame(20, $historique->anciennes_valeurs['nombre_sujets']);
        $this->assertSame(25, $historique->nouvelles_valeurs['nombre_sujets']);
        $this->assertSame('1.250', $historique->anciennes_valeurs['poids_moyen']);
        $this->assertSame('1.400', $historique->nouvelles_valeurs['poids_moyen']);
    }

    public function test_une_correction_sans_changement_n_ecrit_pas_d_historique(): void
    {
        $pesee = $this->pesee();

        $this->actingAs($this->responsable)
            ->put("/pesees/{$pesee->id}", $this->donnees([
                'date_pesee' => $this->jour(-5),
                'nombre_sujets' => 20,
                'poids_moyen' => 1.25,
                'observation' => null,
            ]))
            ->assertSessionHas('succes');

        $this->assertDatabaseCount('historiques_modifications', 0);
    }

    public function test_une_correction_qui_depasse_l_effectif_est_refusee_sans_historique(): void
    {
        $this->mortalite(100, -3);
        $pesee = $this->pesee(['date_pesee' => $this->jour(-1), 'nombre_sujets' => 400]);

        $this->actingAs($this->responsable);

        $this->put("/pesees/{$pesee->id}", $this->donnees(['date_pesee' => $this->jour(-1), 'nombre_sujets' => 401]))
            ->assertSessionHasErrors('nombre_sujets');
        $this->assertSame(400, $pesee->fresh()->nombre_sujets);
        $this->assertDatabaseCount('historiques_modifications', 0);

        $this->put("/pesees/{$pesee->id}", $this->donnees(['date_pesee' => $this->jour(-1), 'nombre_sujets' => 400, 'poids_moyen' => 1.3]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('historiques_modifications', 1);
    }

    public function test_la_correction_est_annulee_si_l_historique_echoue(): void
    {
        $pesee = $this->pesee();

        $this->app->instance(HistoriqueService::class, new class extends HistoriqueService {
            public function enregistrer(User $acteur, string $table, int $enregistrementId, array $anciennes, array $nouvelles): HistoriqueModification
            {
                throw new \RuntimeException('echec historique');
            }
        });

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($this->responsable)
                ->put("/pesees/{$pesee->id}", $this->donnees(['date_pesee' => $this->jour(-5), 'nombre_sujets' => 30]));
            $this->fail('Une exception etait attendue.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('echec historique', $exception->getMessage());
        }

        $this->assertSame(20, $pesee->fresh()->nombre_sujets);
        $this->assertDatabaseCount('historiques_modifications', 0);
    }

    public function test_un_agent_ne_peut_pas_corriger(): void
    {
        $pesee = $this->pesee();

        $this->actingAs($this->agent);

        $this->get("/pesees/{$pesee->id}/modifier")->assertForbidden();
        $this->put("/pesees/{$pesee->id}", $this->donnees(['nombre_sujets' => 30]))->assertForbidden();
        $this->assertSame(20, $pesee->fresh()->nombre_sujets);
    }

    public function test_une_pesee_d_une_autre_ferme_est_introuvable(): void
    {
        $autre = Exploitation::factory()->create();
        $etrangere = Pesee::factory()->create(['exploitation_id' => $autre->id]);

        $this->actingAs($this->responsable);

        $this->get("/pesees/{$etrangere->id}/modifier")->assertNotFound();
        $this->put("/pesees/{$etrangere->id}", $this->donnees(['nombre_sujets' => 30]))->assertNotFound();
        $this->assertSame(20, $etrangere->fresh()->nombre_sujets);
    }

    public function test_un_admin_n_a_pas_acces_aux_pesees(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/pesees')
            ->assertForbidden();
    }

    public function test_une_ferme_inactive_ne_peut_pas_enregistrer_de_pesee(): void
    {
        $this->ferme->update(['statut' => 'inactive']);

        $this->actingAs($this->agent);

        $this->get('/pesees')->assertOk();
        $this->post('/pesees', $this->donnees())->assertSessionHas('erreur');
        $this->assertDatabaseCount('pesees', 0);
    }

    public function test_une_pesee_d_une_bande_terminee_ne_se_corrige_plus(): void
    {
        $pesee = $this->pesee();
        $this->bande->update(['statut' => 'terminee', 'date_fin_reelle' => $this->jour(-1)]);

        $this->actingAs($this->responsable)
            ->put("/pesees/{$pesee->id}", $this->donnees(['date_pesee' => $this->jour(-5), 'nombre_sujets' => 30]))
            ->assertSessionHasErrors('bande_id');

        $this->assertSame(20, $pesee->fresh()->nombre_sujets);
        $this->assertDatabaseCount('historiques_modifications', 0);
    }

    public function test_la_page_de_correction_affiche_l_historique(): void
    {
        $pesee = $this->pesee();

        $this->actingAs($this->responsable)
            ->put("/pesees/{$pesee->id}", $this->donnees(['date_pesee' => $this->jour(-5), 'nombre_sujets' => 20, 'poids_moyen' => 1.4]));

        $this->get("/pesees/{$pesee->id}/modifier")
            ->assertOk()
            ->assertSee('Historique des corrections')
            ->assertSee('1,250 kg')
            ->assertSee('1,400 kg');
    }

    public function test_la_liste_est_filtree_et_isolee_par_ferme(): void
    {
        $this->bande->update(['code' => 'B-ALPHA']);
        $seconde = $this->creerBande(['code' => 'B-BETA']);
        $this->pesee();
        $this->pesee(['bande_id' => $seconde->id]);

        $autre = Exploitation::factory()->create();
        $etrangere = BandeElevage::factory()->create(['exploitation_id' => $autre->id, 'code' => 'B-GAMMA']);
        Pesee::factory()->create(['exploitation_id' => $autre->id, 'bande_id' => $etrangere->id]);

        $this->actingAs($this->agent);

        $this->get('/pesees')
            ->assertOk()
            ->assertSee('B-ALPHA')
            ->assertSee('B-BETA')
            ->assertDontSee('B-GAMMA');

        $this->get('/pesees?bande=' . $this->bande->id)
            ->assertOk()
            ->assertSee('<td>B-ALPHA</td>', false)
            ->assertDontSee('<td>B-BETA</td>', false);
    }
}