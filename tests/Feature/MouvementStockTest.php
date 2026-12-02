<?php

namespace Tests\Feature;

use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\MouvementStock;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MouvementStockTest extends TestCase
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

    private function intrant(array $surcharge = []): Intrant
    {
        return Intrant::factory()->create(array_merge([
            'exploitation_id' => $this->ferme->id,
            'nom' => 'Mais',
            'unite' => 'kg',
            'stock_actuel' => 100,
            'seuil_critique' => 10,
        ], $surcharge));
    }

    private function url(Intrant $intrant): string
    {
        return "/intrants/{$intrant->id}/mouvements";
    }

    public function test_un_responsable_enregistre_une_entree(): void
    {
        $intrant = $this->intrant();

        $this->actingAs($this->responsable)
            ->post($this->url($intrant), ['type' => 'entree', 'quantite' => 25.5, 'motif' => 'Livraison'])
            ->assertRedirect("/intrants/{$intrant->id}");

        $this->assertSame('125.500', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseHas('mouvements_stock', [
            'intrant_id' => $intrant->id,
            'type' => 'entree',
            'quantite' => '25.500',
            'motif' => 'Livraison',
            'user_id' => $this->responsable->id,
            'exploitation_id' => $this->ferme->id,
        ]);
    }

    public function test_un_responsable_enregistre_une_sortie(): void
    {
        $intrant = $this->intrant();

        $this->actingAs($this->responsable)
            ->post($this->url($intrant), ['type' => 'sortie', 'quantite' => 40])
            ->assertSessionHasNoErrors();

        $this->assertSame('60.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseHas('mouvements_stock', ['intrant_id' => $intrant->id, 'type' => 'sortie', 'quantite' => '40.000']);
    }

    public function test_un_responsable_enregistre_des_ajustements_avec_motif(): void
    {
        $intrant = $this->intrant();

        $this->actingAs($this->responsable);

        $this->post($this->url($intrant), ['type' => 'ajustement_hausse', 'quantite' => 4, 'motif' => 'Inventaire'])
            ->assertSessionHasNoErrors();
        $this->post($this->url($intrant), ['type' => 'ajustement_baisse', 'quantite' => 6, 'motif' => 'Perte'])
            ->assertSessionHasNoErrors();

        $this->assertSame('98.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseHas('mouvements_stock', ['intrant_id' => $intrant->id, 'type' => 'ajustement', 'sens_ajustement' => 'augmentation', 'quantite' => '4.000']);
        $this->assertDatabaseHas('mouvements_stock', ['intrant_id' => $intrant->id, 'type' => 'ajustement', 'sens_ajustement' => 'diminution', 'quantite' => '6.000']);
    }

    public function test_un_ajustement_sans_motif_est_refuse(): void
    {
        $intrant = $this->intrant();

        $this->actingAs($this->responsable)
            ->post($this->url($intrant), ['type' => 'ajustement_hausse', 'quantite' => 4])
            ->assertSessionHasErrors('motif');

        $this->assertSame('100.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseCount('mouvements_stock', 0);
    }

    public function test_une_sortie_superieure_au_stock_est_refusee(): void
    {
        $intrant = $this->intrant();

        $this->actingAs($this->responsable);

        $this->post($this->url($intrant), ['type' => 'sortie', 'quantite' => 100.001])
            ->assertSessionHasErrors('quantite');
        $this->assertSame('100.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseCount('mouvements_stock', 0);

        $this->post($this->url($intrant), ['type' => 'sortie', 'quantite' => 100])->assertSessionHasNoErrors();
        $this->assertSame('0.000', $intrant->fresh()->stock_actuel);
    }

    public function test_un_agent_ne_fait_que_des_sorties(): void
    {
        $intrant = $this->intrant();

        $this->actingAs($this->agent);

        $this->post($this->url($intrant), ['type' => 'sortie', 'quantite' => 30])
            ->assertRedirect("/intrants/{$intrant->id}");
        $this->assertSame('70.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseHas('mouvements_stock', ['intrant_id' => $intrant->id, 'user_id' => $this->agent->id, 'type' => 'sortie']);

        $this->post($this->url($intrant), ['type' => 'entree', 'quantite' => 5])->assertForbidden();
        $this->post($this->url($intrant), ['type' => 'ajustement_hausse', 'quantite' => 5, 'motif' => 'Triche'])->assertForbidden();
        $this->post($this->url($intrant), ['quantite' => 5])->assertForbidden();

        $this->assertSame('70.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseCount('mouvements_stock', 1);
    }

    public function test_un_agent_voit_la_fiche_avec_la_seule_sortie_possible(): void
    {
        $intrant = $this->intrant();

        $this->actingAs($this->agent)
            ->get("/intrants/{$intrant->id}")
            ->assertOk()
            ->assertSee('Enregistrer un mouvement')
            ->assertSee('Sortie')
            ->assertDontSee('Ajustement : augmentation');
    }

    public function test_un_admin_n_a_pas_acces(): void
    {
        $intrant = $this->intrant();

        $this->actingAs(User::factory()->admin()->create());

        $this->get('/intrants')->assertForbidden();
        $this->get("/intrants/{$intrant->id}")->assertNotFound();
        $this->post($this->url($intrant), ['type' => 'entree', 'quantite' => 5])->assertNotFound();

        $this->assertDatabaseCount('mouvements_stock', 0);
        $this->assertSame('100.000', $intrant->fresh()->stock_actuel);
    }

    public function test_un_intrant_d_une_autre_ferme_est_introuvable(): void
    {
        $autre = Exploitation::factory()->create();
        $etranger = Intrant::factory()->create(['exploitation_id' => $autre->id, 'stock_actuel' => 100]);

        $this->actingAs($this->responsable);

        $this->get("/intrants/{$etranger->id}")->assertNotFound();
        $this->post($this->url($etranger), ['type' => 'sortie', 'quantite' => 10])->assertNotFound();

        $this->assertSame('100.000', Intrant::withoutGlobalScopes()->find($etranger->id)->stock_actuel);
        $this->assertDatabaseCount('mouvements_stock', 0);
    }

    public function test_un_intrant_inactif_refuse_les_mouvements(): void
    {
        $intrant = $this->intrant(['actif' => false]);

        $this->actingAs($this->responsable);

        $this->post($this->url($intrant), ['type' => 'entree', 'quantite' => 10])->assertSessionHasErrors('intrant_id');
        $this->post($this->url($intrant), ['type' => 'sortie', 'quantite' => 10])->assertSessionHasErrors('intrant_id');

        $this->assertSame('100.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseCount('mouvements_stock', 0);
    }

    public function test_une_ferme_inactive_refuse_les_mouvements(): void
    {
        $intrant = $this->intrant();
        $this->ferme->update(['statut' => 'inactive']);

        $this->actingAs($this->responsable);

        $this->get("/intrants/{$intrant->id}")->assertOk();
        $this->post($this->url($intrant), ['type' => 'sortie', 'quantite' => 10])->assertSessionHas('erreur');

        $this->assertSame('100.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseCount('mouvements_stock', 0);
    }

    public function test_des_donnees_invalides_sont_refusees(): void
    {
        $intrant = $this->intrant();

        $this->actingAs($this->responsable);

        foreach ([0, -1, 1.2345, 1000001, 'abc'] as $quantite) {
            $this->post($this->url($intrant), ['type' => 'sortie', 'quantite' => $quantite])
                ->assertSessionHasErrors('quantite');
        }

        $this->post($this->url($intrant), ['type' => 'inconnu', 'quantite' => 5])->assertSessionHasErrors('type');
        $this->post($this->url($intrant), ['quantite' => 5])->assertSessionHasErrors('type');
        $this->post($this->url($intrant), ['type' => 'sortie', 'quantite' => 5, 'motif' => str_repeat('a', 256)])
            ->assertSessionHasErrors('motif');

        $this->assertSame('100.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseCount('mouvements_stock', 0);
    }

    public function test_les_mouvements_ne_sont_ni_modifiables_ni_supprimables(): void
    {
        $intrant = $this->intrant();
        $mouvement = app(StockService::class)->sortie($this->responsable, $intrant, 10);

        $this->actingAs($this->responsable);

        $this->assertContains($this->put("/intrants/{$intrant->id}/mouvements/{$mouvement->id}", ['quantite' => 1])->getStatusCode(), [404, 405]);
        $this->assertContains($this->delete("/intrants/{$intrant->id}/mouvements/{$mouvement->id}")->getStatusCode(), [404, 405]);
        $this->assertContains($this->delete("/mouvements/{$mouvement->id}")->getStatusCode(), [404, 405]);

        $this->assertDatabaseCount('mouvements_stock', 1);
        $this->assertSame('10.000', $mouvement->fresh()->quantite);
    }

    public function test_la_fiche_liste_les_mouvements_de_cet_intrant_et_les_filtre(): void
    {
        $intrant = $this->intrant();
        $autre = Exploitation::factory()->create();
        $etranger = Intrant::factory()->create(['exploitation_id' => $autre->id]);
        MouvementStock::factory()->create(['exploitation_id' => $autre->id, 'intrant_id' => $etranger->id, 'motif' => 'Mouvement etranger']);

        $service = app(StockService::class);
        $service->entree($this->responsable, $intrant, 50, 'Livraison unique');
        $service->sortie($this->responsable, $intrant, 20, 'Distribution test');

        $this->actingAs($this->responsable);

        $this->get("/intrants/{$intrant->id}")
            ->assertOk()
            ->assertSee('Livraison unique')
            ->assertSee('Distribution test')
            ->assertDontSee('Mouvement etranger');

        $this->get("/intrants/{$intrant->id}?type=sortie")
            ->assertOk()
            ->assertSee('Distribution test')
            ->assertDontSee('Livraison unique');
    }

    public function test_la_fiche_affiche_le_badge_critique(): void
    {
        $critique = $this->intrant(['stock_actuel' => 10, 'seuil_critique' => 10]);
        $normal = $this->intrant(['nom' => 'Soja', 'stock_actuel' => 11, 'seuil_critique' => 10]);

        $this->actingAs($this->responsable);

        $this->get("/intrants/{$critique->id}")->assertOk()->assertSee('Critique');
        $this->get("/intrants/{$normal->id}")->assertOk()->assertDontSee('Critique');
    }
}