<?php

namespace Tests\Feature;

use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\MouvementStock;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class IntrantTest extends TestCase
{
    use DatabaseTransactions;

    private Exploitation $ferme;
    private User $responsable;
    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ferme = Exploitation::factory()->create();
        $this->responsable = User::factory()->responsable()->create(['exploitation_id' => $this->ferme->id]);
        $this->agent = User::factory()->agent()->create(['exploitation_id' => $this->ferme->id]);
    }

    private function donnees(array $surcharge = []): array
    {
        return array_merge([
            'nom' => 'Aliment demarrage',
            'categorie' => 'aliment',
            'unite' => 'kg',
            'seuil_critique' => 50,
            'prix_unitaire' => 2500,
            'stock_initial' => 100,
        ], $surcharge);
    }

    private function intrant(array $surcharge = []): Intrant
    {
        return Intrant::factory()->create(array_merge([
            'exploitation_id' => $this->ferme->id,
            'nom' => 'Intrant test',
            'categorie' => 'aliment',
            'unite' => 'kg',
            'stock_actuel' => 0,
            'seuil_critique' => 50,
        ], $surcharge));
    }

    public function test_un_responsable_cree_un_intrant_avec_son_stock_initial_trace(): void
    {
        $autre = Exploitation::factory()->create();

        $this->actingAs($this->responsable)
            ->post('/intrants', $this->donnees(['exploitation_id' => $autre->id]))
            ->assertRedirect('/intrants');

        $intrant = Intrant::where('nom', 'Aliment demarrage')->firstOrFail();
        $this->assertSame($this->ferme->id, $intrant->exploitation_id);
        $this->assertTrue($intrant->actif);
        $this->assertSame('100.000', $intrant->stock_actuel);

        $mouvement = MouvementStock::where('intrant_id', $intrant->id)->firstOrFail();
        $this->assertSame('entree', $mouvement->type);
        $this->assertSame('Stock initial', $mouvement->motif);
        $this->assertSame('100.000', $mouvement->quantite);
        $this->assertSame($this->responsable->id, $mouvement->user_id);
    }

    public function test_le_stock_ne_peut_pas_etre_impose_directement(): void
    {
        $this->actingAs($this->responsable)
            ->post('/intrants', $this->donnees(['stock_initial' => null, 'stock_actuel' => 999]))
            ->assertRedirect('/intrants');

        $intrant = Intrant::where('nom', 'Aliment demarrage')->firstOrFail();
        $this->assertSame('0.000', $intrant->stock_actuel);
        $this->assertDatabaseCount('mouvements_stock', 0);
        $this->assertFalse($intrant->isFillable('stock_actuel'));
    }

    public function test_des_donnees_invalides_sont_refusees(): void
    {
        $this->actingAs($this->responsable);

        $this->post('/intrants', $this->donnees(['nom' => '', 'categorie' => 'engrais', 'unite' => 'tonne']))
            ->assertSessionHasErrors(['nom', 'categorie', 'unite']);
        $this->post('/intrants', $this->donnees(['seuil_critique' => -1]))->assertSessionHasErrors('seuil_critique');
        $this->post('/intrants', $this->donnees(['prix_unitaire' => 10.123]))->assertSessionHasErrors('prix_unitaire');
        $this->post('/intrants', $this->donnees(['stock_initial' => 1.2345]))->assertSessionHasErrors('stock_initial');
        $this->post('/intrants', $this->donnees(['stock_initial' => -5]))->assertSessionHasErrors('stock_initial');

        $this->assertDatabaseCount('intrants', 0);
    }

    public function test_un_agent_consulte_sans_pouvoir_gerer_et_un_admin_n_a_pas_acces(): void
    {
        $intrant = $this->intrant();

        $this->actingAs($this->agent);

        $this->get('/intrants')->assertOk();
        $this->get('/intrants/creer')->assertForbidden();
        $this->post('/intrants', $this->donnees())->assertForbidden();
        $this->get("/intrants/{$intrant->id}/modifier")->assertForbidden();
        $this->patch("/intrants/{$intrant->id}/statut")->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get('/intrants')->assertForbidden();

        $this->assertDatabaseCount('intrants', 1);
    }

    public function test_un_intrant_d_une_autre_ferme_est_introuvable(): void
    {
        $autre = Exploitation::factory()->create();
        $etranger = Intrant::factory()->create(['exploitation_id' => $autre->id, 'nom' => 'Etranger']);

        $this->actingAs($this->responsable);

        $this->get("/intrants/{$etranger->id}/modifier")->assertNotFound();
        $this->put("/intrants/{$etranger->id}", ['nom' => 'Piratage', 'seuil_critique' => 1, 'prix_unitaire' => 1])->assertNotFound();
        $this->patch("/intrants/{$etranger->id}/statut")->assertNotFound();
        $this->assertSame('Etranger', $etranger->fresh()->nom);
        $this->assertTrue($etranger->fresh()->actif);
    }

    public function test_sans_mouvement_la_categorie_et_l_unite_sont_modifiables(): void
    {
        $intrant = $this->intrant();

        $this->actingAs($this->responsable)
            ->put("/intrants/{$intrant->id}", [
                'nom' => 'Medicament A',
                'categorie' => 'medicament',
                'unite' => 'dose',
                'seuil_critique' => 10,
                'prix_unitaire' => 1200,
            ])
            ->assertRedirect('/intrants');

        $intrant->refresh();
        $this->assertSame('Medicament A', $intrant->nom);
        $this->assertSame('medicament', $intrant->categorie);
        $this->assertSame('dose', $intrant->unite);
    }

    public function test_avec_des_mouvements_la_categorie_et_l_unite_sont_verrouillees(): void
    {
        $this->actingAs($this->responsable)->post('/intrants', $this->donnees());
        $intrant = Intrant::where('nom', 'Aliment demarrage')->firstOrFail();

        $this->put("/intrants/{$intrant->id}", [
            'nom' => 'Renomme',
            'categorie' => 'vaccin',
            'unite' => 'dose',
            'seuil_critique' => 20,
            'prix_unitaire' => 3000,
            'stock_actuel' => 5,
        ])->assertRedirect('/intrants');

        $intrant->refresh();
        $this->assertSame('Renomme', $intrant->nom);
        $this->assertSame('20.000', $intrant->seuil_critique);
        $this->assertSame('aliment', $intrant->categorie);
        $this->assertSame('kg', $intrant->unite);
        $this->assertSame('100.000', $intrant->stock_actuel);
    }

    public function test_un_responsable_active_et_desactive_un_intrant(): void
    {
        $intrant = $this->intrant();

        $this->actingAs($this->responsable);

        $this->patch("/intrants/{$intrant->id}/statut");
        $this->assertFalse($intrant->fresh()->actif);

        $this->patch("/intrants/{$intrant->id}/statut");
        $this->assertTrue($intrant->fresh()->actif);
    }

    public function test_une_ferme_inactive_ne_peut_pas_creer_d_intrant(): void
    {
        $this->ferme->update(['statut' => 'inactive']);

        $this->actingAs($this->responsable);

        $this->get('/intrants')->assertOk();
        $this->post('/intrants', $this->donnees())->assertSessionHas('erreur');
        $this->assertDatabaseCount('intrants', 0);
    }

    public function test_la_liste_est_filtree_et_isolee_par_ferme(): void
    {
        $this->intrant(['nom' => 'Mais concasse', 'stock_actuel' => 500, 'seuil_critique' => 50]);
        $this->intrant(['nom' => 'Vitamine rare', 'categorie' => 'medicament', 'stock_actuel' => 5, 'seuil_critique' => 50]);

        $autre = Exploitation::factory()->create();
        Intrant::factory()->create(['exploitation_id' => $autre->id, 'nom' => 'Intrus etranger']);

        $this->actingAs($this->responsable);

        $this->get('/intrants')
            ->assertOk()
            ->assertSee('Mais concasse')
            ->assertSee('Vitamine rare')
            ->assertDontSee('Intrus etranger');

        $this->get('/intrants?critique=1')
            ->assertOk()
            ->assertSee('<td>Vitamine rare</td>', false)
            ->assertDontSee('<td>Mais concasse</td>', false);

        $this->get('/intrants?categorie=aliment')
            ->assertOk()
            ->assertSee('<td>Mais concasse</td>', false)
            ->assertDontSee('<td>Vitamine rare</td>', false);

        $this->get('/intrants?q=vitamine')
            ->assertOk()
            ->assertSee('<td>Vitamine rare</td>', false)
            ->assertDontSee('<td>Mais concasse</td>', false);
    }
}