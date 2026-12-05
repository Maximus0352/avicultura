<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\BandeElevage;
use App\Models\Exploitation;
use App\Models\OperationFinanciere;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use DatabaseTransactions;

    private Exploitation $ferme;
    private User $responsable;
    private BandeElevage $bande;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ferme = Exploitation::factory()->create();
        $this->responsable = User::factory()->responsable()->create(['exploitation_id' => $this->ferme->id]);
        $this->bande = BandeElevage::factory()->create([
            'exploitation_id' => $this->ferme->id,
            'code' => 'B-ALPHA',
            'statut' => 'en_cours',
        ]);
    }

    private function donnees(array $surcharge = []): array
    {
        return array_merge([
            'type' => 'depense',
            'categorie' => 'aliment',
            'montant' => 150000,
            'date_operation' => now()->subDay()->toDateString(),
            'description' => 'Achat de mais',
        ], $surcharge);
    }

    private function operation(array $surcharge = []): OperationFinanciere
    {
        return OperationFinanciere::factory()->create(array_merge([
            'exploitation_id' => $this->ferme->id,
            'user_id' => $this->responsable->id,
        ], $surcharge));
    }

    public function test_un_responsable_enregistre_une_depense_dans_sa_ferme(): void
    {
        $autre = Exploitation::factory()->create();

        $this->actingAs($this->responsable)
            ->post('/finances', $this->donnees(['exploitation_id' => $autre->id, 'user_id' => 999]))
            ->assertRedirect('/finances');

        $operation = OperationFinanciere::firstOrFail();
        $this->assertSame($this->ferme->id, $operation->exploitation_id);
        $this->assertSame($this->responsable->id, $operation->user_id);
        $this->assertSame('depense', $operation->type);
        $this->assertSame('150000.00', $operation->montant);
        $this->assertNull($operation->bande_id);
    }

    public function test_une_recette_manuelle_n_accepte_que_la_categorie_autre(): void
    {
        $this->actingAs($this->responsable);

        $this->post('/finances', $this->donnees(['type' => 'recette', 'categorie' => 'vente_volailles']))
            ->assertSessionHasErrors('categorie');
        $this->post('/finances', $this->donnees(['type' => 'recette', 'categorie' => 'aliment']))
            ->assertSessionHasErrors('categorie');
        $this->post('/finances', $this->donnees(['type' => 'depense', 'categorie' => 'vente_volailles']))
            ->assertSessionHasErrors('categorie');
        $this->assertDatabaseCount('operations_financieres', 0);

        $this->post('/finances', $this->donnees(['type' => 'recette', 'categorie' => 'autre']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('operations_financieres', 1);
    }

    public function test_une_activite_liee_impose_sa_bande(): void
    {
        $autreBande = BandeElevage::factory()->create(['exploitation_id' => $this->ferme->id, 'statut' => 'en_cours']);
        $activite = Activite::factory()->create([
            'exploitation_id' => $this->ferme->id,
            'bande_id' => $this->bande->id,
        ]);

        $this->actingAs($this->responsable)
            ->post('/finances', $this->donnees(['activite_id' => $activite->id, 'bande_id' => $autreBande->id]))
            ->assertSessionHasNoErrors();

        $operation = OperationFinanciere::firstOrFail();
        $this->assertSame($activite->id, $operation->activite_id);
        $this->assertSame($this->bande->id, $operation->bande_id);
    }

    public function test_une_bande_ou_une_activite_d_une_autre_ferme_est_refusee(): void
    {
        $autre = Exploitation::factory()->create();
        $etrangere = BandeElevage::factory()->create(['exploitation_id' => $autre->id, 'statut' => 'en_cours']);
        $activiteEtrangere = Activite::factory()->create(['exploitation_id' => $autre->id]);
        $annulee = BandeElevage::factory()->create(['exploitation_id' => $this->ferme->id, 'statut' => 'annulee']);

        $this->actingAs($this->responsable);

        $this->post('/finances', $this->donnees(['bande_id' => $etrangere->id]))->assertSessionHasErrors('bande_id');
        $this->post('/finances', $this->donnees(['bande_id' => $annulee->id]))->assertSessionHasErrors('bande_id');
        $this->post('/finances', $this->donnees(['activite_id' => $activiteEtrangere->id]))->assertSessionHasErrors('activite_id');

        $this->assertDatabaseCount('operations_financieres', 0);
    }

    public function test_des_donnees_invalides_sont_refusees(): void
    {
        $this->actingAs($this->responsable);

        foreach ([0, -1, 10.123, 100000000001, 'abc'] as $montant) {
            $this->post('/finances', $this->donnees(['montant' => $montant]))->assertSessionHasErrors('montant');
        }

        $this->post('/finances', $this->donnees(['date_operation' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('date_operation');
        $this->post('/finances', $this->donnees(['type' => 'virement']))->assertSessionHasErrors('type');

        $this->assertDatabaseCount('operations_financieres', 0);
    }

    public function test_le_solde_est_la_difference_entre_recettes_et_depenses_sur_la_periode(): void
    {
        $this->operation(['type' => 'recette', 'categorie' => 'autre', 'montant' => 500000, 'date_operation' => now()->toDateString()]);
        $this->operation(['type' => 'depense', 'categorie' => 'aliment', 'montant' => 120000.50, 'date_operation' => now()->toDateString()]);
        $this->operation(['type' => 'depense', 'categorie' => 'energie', 'montant' => 30000, 'date_operation' => now()->toDateString()]);
        $this->operation(['type' => 'depense', 'categorie' => 'autre', 'montant' => 999999, 'date_operation' => now()->subMonths(3)->toDateString()]);

        $this->actingAs($this->responsable);

        $this->get('/finances')
            ->assertOk()
            ->assertSee('500 000,00')
            ->assertSee('150 000,50')
            ->assertSee('349 999,50');
    }

    public function test_le_solde_porte_sur_toute_la_periode_et_pas_seulement_sur_la_page(): void
    {
        foreach (range(1, 12) as $unused) {
            $this->operation(['type' => 'recette', 'categorie' => 'autre', 'montant' => 1000, 'date_operation' => now()->toDateString()]);
        }

        $this->actingAs($this->responsable)
            ->get('/finances')
            ->assertOk()
            ->assertSee('12 000,00');
    }

    public function test_les_filtres_et_l_isolation_par_ferme(): void
    {
        $this->operation(['type' => 'depense', 'categorie' => 'aliment', 'montant' => 1000, 'description' => 'Depense visible', 'bande_id' => $this->bande->id]);
        $this->operation(['type' => 'recette', 'categorie' => 'autre', 'montant' => 2000, 'description' => 'Recette visible']);

        $autre = Exploitation::factory()->create();
        OperationFinanciere::factory()->create(['exploitation_id' => $autre->id, 'description' => 'Operation etrangere']);

        $this->actingAs($this->responsable);

        $this->get('/finances')
            ->assertOk()
            ->assertSee('Depense visible')
            ->assertSee('Recette visible')
            ->assertDontSee('Operation etrangere');

        $this->get('/finances?type=recette')
            ->assertOk()
            ->assertSee('Recette visible')
            ->assertDontSee('Depense visible');

        $this->get('/finances?bande=' . $this->bande->id)
            ->assertOk()
            ->assertSee('Depense visible')
            ->assertDontSee('Recette visible');
    }

    public function test_les_recettes_de_vente_apparaissent_et_ne_peuvent_pas_etre_dupliquees_a_la_main(): void
    {
        $this->actingAs($this->responsable)->post('/ventes', [
            'bande_id' => $this->bande->id,
            'date_vente' => now()->toDateString(),
            'nombre_sujets' => 10,
            'montant_total' => 80000,
        ]);

        $this->get('/finances')->assertOk()->assertSee('Vente de volailles')->assertSee('80 000,00');

        $this->post('/finances', $this->donnees(['type' => 'recette', 'categorie' => 'vente_volailles', 'montant' => 80000]))
            ->assertSessionHasErrors('categorie');

        $this->assertSame(1, OperationFinanciere::where('categorie', 'vente_volailles')->count());
    }

    public function test_un_agent_et_un_admin_n_ont_pas_acces(): void
    {
        $this->actingAs(User::factory()->agent()->create(['exploitation_id' => $this->ferme->id]));
        $this->get('/finances')->assertForbidden();
        $this->post('/finances', $this->donnees())->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        $this->get('/finances')->assertForbidden();

        $this->assertDatabaseCount('operations_financieres', 0);
    }

    public function test_une_ferme_inactive_est_en_lecture_seule(): void
    {
        $this->ferme->update(['statut' => 'inactive']);

        $this->actingAs($this->responsable);

        $this->get('/finances')->assertOk();
        $this->post('/finances', $this->donnees())->assertSessionHas('erreur');
        $this->assertDatabaseCount('operations_financieres', 0);
    }

    public function test_une_operation_n_est_ni_modifiable_ni_supprimable(): void
    {
        $operation = $this->operation(['montant' => 1000]);

        $this->actingAs($this->responsable);

        $this->assertContains($this->put("/finances/{$operation->id}", ['montant' => 1])->getStatusCode(), [404, 405]);
        $this->assertContains($this->delete("/finances/{$operation->id}")->getStatusCode(), [404, 405]);
        $this->assertSame('1000.00', $operation->fresh()->montant);
    }
}