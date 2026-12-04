<?php

namespace Tests\Feature;

use App\Models\BandeElevage;
use App\Models\Exploitation;
use App\Models\Mortalite;
use App\Models\OperationFinanciere;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VenteTest extends TestCase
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
        $this->bande = $this->creerBande(['code' => 'B-ALPHA']);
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
            'date_vente' => $this->jour(-1),
            'nombre_sujets' => 100,
            'montant_total' => 400000,
        ], $surcharge);
    }

    public function test_une_vente_cree_sa_recette_dans_la_meme_transaction(): void
    {
        $autre = Exploitation::factory()->create();

        $this->actingAs($this->responsable)
            ->post('/ventes', $this->donnees(['exploitation_id' => $autre->id, 'user_id' => 999]))
            ->assertRedirect('/ventes');

        $vente = Vente::firstOrFail();
        $this->assertSame($this->ferme->id, $vente->exploitation_id);
        $this->assertSame($this->responsable->id, $vente->user_id);

        $recette = OperationFinanciere::where('vente_id', $vente->id)->firstOrFail();
        $this->assertSame('recette', $recette->type);
        $this->assertSame('vente_volailles', $recette->categorie);
        $this->assertSame('400000.00', $recette->montant);
        $this->assertSame($this->bande->id, $recette->bande_id);
        $this->assertSame($this->responsable->id, $recette->user_id);
        $this->assertSame($vente->date_vente->toDateString(), $recette->date_operation->toDateString());
    }

    public function test_un_echec_de_la_recette_annule_la_vente(): void
    {
        OperationFinanciere::creating(function () {
            throw new \RuntimeException('echec recette');
        });

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($this->responsable)->post('/ventes', $this->donnees());
            $this->fail('Une exception etait attendue.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('echec recette', $exception->getMessage());
        }

        $this->assertDatabaseCount('ventes', 0);
        $this->assertDatabaseCount('operations_financieres', 0);
    }

    public function test_une_recette_ne_peut_etre_liee_qu_a_une_seule_vente(): void
    {
        $this->actingAs($this->responsable)->post('/ventes', $this->donnees());
        $vente = Vente::firstOrFail();

        try {
            DB::table('operations_financieres')->insert([
                'exploitation_id' => $this->ferme->id,
                'vente_id' => $vente->id,
                'user_id' => $this->responsable->id,
                'type' => 'recette',
                'categorie' => 'vente_volailles',
                'montant' => 1,
                'date_operation' => $this->jour(0),
            ]);
            $this->fail('La contrainte d\'unicite aurait du refuser la seconde recette.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('vente_id', $exception->getMessage());
        }

        $this->assertSame(1, OperationFinanciere::where('vente_id', $vente->id)->count());
    }

    public function test_le_total_des_mortalites_et_des_ventes_ne_depasse_pas_l_effectif(): void
    {
        Mortalite::factory()->create([
            'exploitation_id' => $this->ferme->id,
            'bande_id' => $this->bande->id,
            'quantite' => 100,
            'date_mortalite' => $this->jour(0),
        ]);

        $this->actingAs($this->responsable);

        $this->post('/ventes', $this->donnees(['date_vente' => $this->jour(-10), 'nombre_sujets' => 401]))
            ->assertSessionHasErrors('nombre_sujets');
        $this->assertDatabaseCount('ventes', 0);
        $this->assertDatabaseCount('operations_financieres', 0);

        $this->post('/ventes', $this->donnees(['date_vente' => $this->jour(-10), 'nombre_sujets' => 400]))
            ->assertSessionHasNoErrors();
        $this->post('/ventes', $this->donnees(['nombre_sujets' => 1]))
            ->assertSessionHasErrors('nombre_sujets');

        $this->assertDatabaseCount('ventes', 1);
    }

    public function test_une_bande_non_en_cours_ou_d_une_autre_ferme_est_refusee(): void
    {
        $autre = Exploitation::factory()->create();
        $etrangere = BandeElevage::factory()->create(['exploitation_id' => $autre->id, 'statut' => 'en_cours']);

        $this->actingAs($this->responsable);

        foreach (['planifiee', 'terminee', 'annulee'] as $statut) {
            $this->post('/ventes', $this->donnees(['bande_id' => $this->creerBande(['statut' => $statut])->id]))
                ->assertSessionHasErrors('bande_id');
        }

        $this->post('/ventes', $this->donnees(['bande_id' => $etrangere->id]))->assertSessionHasErrors('bande_id');

        $this->assertDatabaseCount('ventes', 0);
    }

    public function test_la_date_doit_etre_dans_la_periode_de_la_bande(): void
    {
        $this->actingAs($this->responsable);

        $this->post('/ventes', $this->donnees(['date_vente' => $this->jour(1)]))->assertSessionHasErrors('date_vente');
        $this->post('/ventes', $this->donnees(['date_vente' => $this->jour(-31)]))->assertSessionHasErrors('date_vente');
        $this->assertDatabaseCount('ventes', 0);

        $this->post('/ventes', $this->donnees(['date_vente' => $this->jour(-30), 'nombre_sujets' => 10]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('ventes', 1);
    }

    public function test_des_donnees_invalides_sont_refusees(): void
    {
        $this->actingAs($this->responsable);

        foreach ([0, -5, 1.5] as $nombre) {
            $this->post('/ventes', $this->donnees(['nombre_sujets' => $nombre]))->assertSessionHasErrors('nombre_sujets');
        }

        foreach ([0, -1, 10.123, 100000000001, 'abc'] as $montant) {
            $this->post('/ventes', $this->donnees(['montant_total' => $montant]))->assertSessionHasErrors('montant_total');
        }

        $this->assertDatabaseCount('ventes', 0);
        $this->assertDatabaseCount('operations_financieres', 0);
    }

    public function test_un_agent_et_un_admin_n_ont_pas_acces(): void
    {
        $this->actingAs(User::factory()->agent()->create(['exploitation_id' => $this->ferme->id]));
        $this->get('/ventes')->assertForbidden();
        $this->post('/ventes', $this->donnees())->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        $this->get('/ventes')->assertForbidden();
        $this->post('/ventes', $this->donnees())->assertForbidden();

        $this->assertDatabaseCount('ventes', 0);
    }

    public function test_une_ferme_inactive_ne_peut_pas_enregistrer_de_vente(): void
    {
        $this->ferme->update(['statut' => 'inactive']);

        $this->actingAs($this->responsable);

        $this->get('/ventes')->assertOk();
        $this->post('/ventes', $this->donnees())->assertSessionHas('erreur');
        $this->assertDatabaseCount('ventes', 0);
    }

    public function test_une_vente_n_est_ni_modifiable_ni_supprimable(): void
    {
        $this->actingAs($this->responsable)->post('/ventes', $this->donnees());
        $vente = Vente::firstOrFail();

        $this->assertContains($this->put("/ventes/{$vente->id}", ['nombre_sujets' => 1])->getStatusCode(), [404, 405]);
        $this->assertContains($this->delete("/ventes/{$vente->id}")->getStatusCode(), [404, 405]);

        $this->assertSame(100, $vente->fresh()->nombre_sujets);
        $this->assertDatabaseCount('operations_financieres', 1);
    }

    public function test_la_liste_est_filtree_isolee_et_affiche_le_total(): void
    {
        $seconde = $this->creerBande(['code' => 'B-BETA']);
        $autre = Exploitation::factory()->create();

        Vente::factory()->create([
            'exploitation_id' => $this->ferme->id, 'bande_id' => $this->bande->id,
            'user_id' => $this->responsable->id, 'nombre_sujets' => 10, 'montant_total' => 100000,
        ]);
        Vente::factory()->create([
            'exploitation_id' => $this->ferme->id, 'bande_id' => $seconde->id,
            'user_id' => $this->responsable->id, 'nombre_sujets' => 20, 'montant_total' => 50000,
        ]);
        $etrangere = BandeElevage::factory()->create(['exploitation_id' => $autre->id, 'code' => 'B-GAMMA']);
        Vente::factory()->create(['exploitation_id' => $autre->id, 'bande_id' => $etrangere->id]);

        $this->actingAs($this->responsable);

        $this->get('/ventes')
            ->assertOk()
            ->assertSee('<td>B-ALPHA</td>', false)
            ->assertSee('<td>B-BETA</td>', false)
            ->assertDontSee('B-GAMMA')
            ->assertSee('150 000,00');

        $this->get('/ventes?bande=' . $this->bande->id)
            ->assertOk()
            ->assertSee('<td>B-ALPHA</td>', false)
            ->assertDontSee('<td>B-BETA</td>', false)
            ->assertSee('100 000,00');
    }
}