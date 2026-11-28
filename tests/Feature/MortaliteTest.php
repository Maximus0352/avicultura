<?php

namespace Tests\Feature;

use App\Models\BandeElevage;
use App\Models\Exploitation;
use App\Models\HistoriqueModification;
use App\Models\Mortalite;
use App\Models\User;
use App\Models\Vente;
use App\Services\HistoriqueService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MortaliteTest extends TestCase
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
            'date_mortalite' => $this->jour(-1),
            'quantite' => 10,
            'motif' => 'maladie',
            'observation' => 'RAS',
        ], $surcharge);
    }

    private function mortalite(array $surcharge = []): Mortalite
    {
        return Mortalite::factory()->create(array_merge([
            'exploitation_id' => $this->ferme->id,
            'bande_id' => $this->bande->id,
            'user_id' => $this->agent->id,
            'date_mortalite' => $this->jour(-5),
            'quantite' => 5,
            'motif' => 'maladie',
            'observation' => null,
        ], $surcharge));
    }

    private function vente(int $nombre, int $jours): Vente
    {
        return Vente::factory()->create([
            'exploitation_id' => $this->ferme->id,
            'bande_id' => $this->bande->id,
            'nombre_sujets' => $nombre,
            'date_vente' => $this->jour($jours),
        ]);
    }

    public function test_un_agent_enregistre_une_mortalite_dans_sa_ferme(): void
    {
        $autre = Exploitation::factory()->create();

        $this->actingAs($this->agent)
            ->post('/mortalites', $this->donnees(['exploitation_id' => $autre->id, 'user_id' => 999]))
            ->assertRedirect('/mortalites');

        $this->assertDatabaseHas('mortalites', [
            'bande_id' => $this->bande->id,
            'quantite' => 10,
            'user_id' => $this->agent->id,
            'exploitation_id' => $this->ferme->id,
        ]);
    }

    public function test_un_responsable_enregistre_une_mortalite(): void
    {
        $this->actingAs($this->responsable)
            ->post('/mortalites', $this->donnees())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mortalites', ['user_id' => $this->responsable->id, 'quantite' => 10]);
    }

    public function test_une_bande_non_en_cours_est_refusee(): void
    {
        $this->actingAs($this->agent);

        foreach (['planifiee', 'terminee', 'annulee'] as $statut) {
            $bande = $this->creerBande(['statut' => $statut]);

            $this->post('/mortalites', $this->donnees(['bande_id' => $bande->id]))
                ->assertSessionHasErrors('bande_id');
        }

        $this->assertDatabaseCount('mortalites', 0);
    }

    public function test_une_bande_d_une_autre_ferme_est_refusee(): void
    {
        $autre = Exploitation::factory()->create();
        $etrangere = BandeElevage::factory()->create(['exploitation_id' => $autre->id, 'statut' => 'en_cours']);

        $this->actingAs($this->agent)
            ->post('/mortalites', $this->donnees(['bande_id' => $etrangere->id]))
            ->assertSessionHasErrors('bande_id');

        $this->assertDatabaseCount('mortalites', 0);
    }

    public function test_la_date_doit_etre_dans_la_periode_de_la_bande(): void
    {
        $this->actingAs($this->agent);

        $this->post('/mortalites', $this->donnees(['date_mortalite' => $this->jour(1)]))
            ->assertSessionHasErrors('date_mortalite');
        $this->post('/mortalites', $this->donnees(['date_mortalite' => $this->jour(-31)]))
            ->assertSessionHasErrors('date_mortalite');
        $this->assertDatabaseCount('mortalites', 0);

        $this->post('/mortalites', $this->donnees(['date_mortalite' => $this->jour(-30)]))
            ->assertSessionHasNoErrors();
        $this->post('/mortalites', $this->donnees(['date_mortalite' => $this->jour(0)]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('mortalites', 2);
    }

    public function test_la_quantite_ne_peut_pas_depasser_l_effectif_vivant(): void
    {
        $this->mortalite(['quantite' => 380]);
        $this->vente(100, -2);

        $this->actingAs($this->agent);

        $this->post('/mortalites', $this->donnees(['quantite' => 21]))->assertSessionHasErrors('quantite');
        $this->assertDatabaseCount('mortalites', 1);

        $this->post('/mortalites', $this->donnees(['quantite' => 20]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('mortalites', 2);

        $this->post('/mortalites', $this->donnees(['quantite' => 1]))->assertSessionHasErrors('quantite');
    }

    public function test_une_mortalite_antidatee_ne_rend_pas_l_effectif_negatif_aux_dates_suivantes(): void
    {
        $this->vente(300, -1);

        $this->actingAs($this->agent);

        $this->post('/mortalites', $this->donnees(['date_mortalite' => $this->jour(-20), 'quantite' => 201]))
            ->assertSessionHasErrors('quantite');
        $this->assertDatabaseCount('mortalites', 0);

        $this->post('/mortalites', $this->donnees(['date_mortalite' => $this->jour(-20), 'quantite' => 200]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('mortalites', 1);
    }

    public function test_des_donnees_invalides_sont_refusees(): void
    {
        $this->actingAs($this->agent)
            ->post('/mortalites', $this->donnees(['quantite' => 0, 'motif' => 'inconnu-total']))
            ->assertSessionHasErrors(['quantite', 'motif']);

        $this->assertDatabaseCount('mortalites', 0);
    }

    public function test_une_correction_est_historisee(): void
    {
        $mortalite = $this->mortalite(['quantite' => 5, 'motif' => 'maladie']);

        $this->actingAs($this->responsable)
            ->put("/mortalites/{$mortalite->id}", $this->donnees([
                'date_mortalite' => $this->jour(-5),
                'quantite' => 8,
                'motif' => 'accident',
            ]))
            ->assertRedirect("/mortalites/{$mortalite->id}/modifier");

        $mortalite->refresh();
        $this->assertSame(8, $mortalite->quantite);
        $this->assertSame('accident', $mortalite->motif);
        $this->assertSame($this->agent->id, $mortalite->user_id);

        $historique = HistoriqueModification::where('enregistrement_id', $mortalite->id)->firstOrFail();
        $this->assertSame('mortalites', $historique->table_concernee);
        $this->assertSame($this->responsable->id, $historique->user_id);
        $this->assertSame(5, $historique->anciennes_valeurs['quantite']);
        $this->assertSame(8, $historique->nouvelles_valeurs['quantite']);
        $this->assertSame('maladie', $historique->anciennes_valeurs['motif']);
        $this->assertSame('accident', $historique->nouvelles_valeurs['motif']);
    }

    public function test_une_correction_sans_changement_n_ecrit_pas_d_historique(): void
    {
        $mortalite = $this->mortalite();

        $this->actingAs($this->responsable)
            ->put("/mortalites/{$mortalite->id}", $this->donnees([
                'date_mortalite' => $this->jour(-5),
                'quantite' => 5,
                'motif' => 'maladie',
                'observation' => null,
            ]))
            ->assertSessionHas('succes');

        $this->assertDatabaseCount('historiques_modifications', 0);
    }

    public function test_une_correction_qui_depasse_l_effectif_est_refusee_sans_historique(): void
    {
        $mortalite = $this->mortalite(['quantite' => 5]);
        $this->vente(490, -2);

        $this->actingAs($this->responsable);

        $this->put("/mortalites/{$mortalite->id}", $this->donnees(['date_mortalite' => $this->jour(-5), 'quantite' => 11]))
            ->assertSessionHasErrors('quantite');
        $this->assertSame(5, $mortalite->fresh()->quantite);
        $this->assertDatabaseCount('historiques_modifications', 0);

        $this->put("/mortalites/{$mortalite->id}", $this->donnees(['date_mortalite' => $this->jour(-5), 'quantite' => 10]))
            ->assertSessionHasNoErrors();
        $this->assertSame(10, $mortalite->fresh()->quantite);
        $this->assertDatabaseCount('historiques_modifications', 1);
    }

    public function test_la_correction_est_annulee_si_l_historique_echoue(): void
    {
        $mortalite = $this->mortalite(['quantite' => 5]);

        $this->app->instance(HistoriqueService::class, new class extends HistoriqueService {
            public function enregistrer(User $acteur, string $table, int $enregistrementId, array $anciennes, array $nouvelles): HistoriqueModification
            {
                throw new \RuntimeException('echec historique');
            }
        });

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($this->responsable)
                ->put("/mortalites/{$mortalite->id}", $this->donnees(['date_mortalite' => $this->jour(-5), 'quantite' => 9]));
            $this->fail('Une exception etait attendue.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('echec historique', $exception->getMessage());
        }

        $this->assertSame(5, $mortalite->fresh()->quantite);
        $this->assertDatabaseCount('historiques_modifications', 0);
    }

    public function test_un_agent_ne_peut_pas_corriger(): void
    {
        $mortalite = $this->mortalite();

        $this->actingAs($this->agent);

        $this->get("/mortalites/{$mortalite->id}/modifier")->assertForbidden();
        $this->put("/mortalites/{$mortalite->id}", $this->donnees(['quantite' => 9]))->assertForbidden();
        $this->assertSame(5, $mortalite->fresh()->quantite);
    }

    public function test_une_mortalite_d_une_autre_ferme_est_introuvable(): void
    {
        $autre = Exploitation::factory()->create();
        $etrangere = Mortalite::factory()->create(['exploitation_id' => $autre->id]);

        $this->actingAs($this->responsable);

        $this->get("/mortalites/{$etrangere->id}/modifier")->assertNotFound();
        $this->put("/mortalites/{$etrangere->id}", $this->donnees(['quantite' => 9]))->assertNotFound();
        $this->assertSame(5, $etrangere->fresh()->quantite);
    }

    public function test_un_admin_n_a_pas_acces_aux_mortalites(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/mortalites')
            ->assertForbidden();
    }

    public function test_une_ferme_inactive_ne_peut_pas_enregistrer_de_mortalite(): void
    {
        $this->ferme->update(['statut' => 'inactive']);

        $this->actingAs($this->agent);

        $this->get('/mortalites')->assertOk();
        $this->post('/mortalites', $this->donnees())->assertSessionHas('erreur');
        $this->assertDatabaseCount('mortalites', 0);
    }

    public function test_une_mortalite_d_une_bande_terminee_ne_se_corrige_plus(): void
    {
        $mortalite = $this->mortalite();
        $this->bande->update(['statut' => 'terminee', 'date_fin_reelle' => $this->jour(-1)]);

        $this->actingAs($this->responsable)
            ->put("/mortalites/{$mortalite->id}", $this->donnees(['date_mortalite' => $this->jour(-5), 'quantite' => 9]))
            ->assertSessionHasErrors('bande_id');

        $this->assertSame(5, $mortalite->fresh()->quantite);
        $this->assertDatabaseCount('historiques_modifications', 0);
    }

    public function test_la_liste_est_filtree_et_isolee_par_ferme(): void
    {
        $this->bande->update(['code' => 'B-ALPHA']);
        $seconde = $this->creerBande(['code' => 'B-BETA']);
        $this->mortalite();
        $this->mortalite(['bande_id' => $seconde->id]);

        $autre = Exploitation::factory()->create();
        $etrangere = BandeElevage::factory()->create(['exploitation_id' => $autre->id, 'code' => 'B-GAMMA']);
        Mortalite::factory()->create(['exploitation_id' => $autre->id, 'bande_id' => $etrangere->id]);

        $this->actingAs($this->agent);

        $this->get('/mortalites')
            ->assertOk()
            ->assertSee('B-ALPHA')
            ->assertSee('B-BETA')
            ->assertDontSee('B-GAMMA');

        $this->get('/mortalites?bande=' . $this->bande->id)
            ->assertOk()
            ->assertSee('<td>B-ALPHA</td>', false)
            ->assertDontSee('<td>B-BETA</td>', false);
    }

    public function test_la_page_de_correction_affiche_l_historique(): void
    {
        $mortalite = $this->mortalite(['quantite' => 5, 'motif' => 'maladie']);

        $this->actingAs($this->responsable)
            ->put("/mortalites/{$mortalite->id}", $this->donnees([
                'date_mortalite' => $this->jour(-5),
                'quantite' => 8,
                'motif' => 'accident',
            ]));

        $this->get("/mortalites/{$mortalite->id}/modifier")
            ->assertOk()
            ->assertSee('Historique des corrections')
            ->assertSee('Maladie')
            ->assertSee('Accident');
    }
}