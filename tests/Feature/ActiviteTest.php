<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\BandeElevage;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ActiviteTest extends TestCase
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
            'date_debut' => $this->jour(-30),
            'date_fin_prevue' => $this->jour(30),
        ], $surcharge));
    }

    private function donnees(array $surcharge = []): array
    {
        return array_merge([
            'bande_id' => $this->bande->id,
            'type' => 'vaccination',
            'date_activite' => $this->jour(-1),
            'description' => 'Vaccin Newcastle',
        ], $surcharge);
    }

    private function activite(array $surcharge = []): Activite
    {
        return Activite::factory()->create(array_merge([
            'exploitation_id' => $this->ferme->id,
            'bande_id' => $this->bande->id,
            'user_id' => $this->agent->id,
            'type' => 'nettoyage',
            'date_activite' => $this->jour(-5),
            'description' => 'Nettoyage initial',
        ], $surcharge));
    }

    public function test_un_agent_enregistre_une_activite_dans_sa_ferme(): void
    {
        $autre = Exploitation::factory()->create();

        $this->actingAs($this->agent)
            ->post('/activites', $this->donnees(['exploitation_id' => $autre->id, 'user_id' => 999]))
            ->assertRedirect('/activites');

        $this->assertDatabaseHas('activites', [
            'bande_id' => $this->bande->id,
            'type' => 'vaccination',
            'user_id' => $this->agent->id,
            'exploitation_id' => $this->ferme->id,
        ]);
    }

    public function test_un_responsable_enregistre_une_activite(): void
    {
        $this->actingAs($this->responsable)
            ->post('/activites', $this->donnees())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('activites', ['user_id' => $this->responsable->id, 'type' => 'vaccination']);
    }

    public function test_une_bande_non_en_cours_est_refusee(): void
    {
        $this->actingAs($this->agent);

        foreach (['planifiee', 'terminee', 'annulee'] as $statut) {
            $bande = $this->creerBande(['statut' => $statut]);

            $this->post('/activites', $this->donnees(['bande_id' => $bande->id]))
                ->assertSessionHasErrors('bande_id');
        }

        $this->assertDatabaseCount('activites', 0);
    }

    public function test_une_bande_d_une_autre_ferme_est_refusee(): void
    {
        $autre = Exploitation::factory()->create();
        $etrangere = BandeElevage::factory()->create(['exploitation_id' => $autre->id, 'statut' => 'en_cours']);

        $this->actingAs($this->agent)
            ->post('/activites', $this->donnees(['bande_id' => $etrangere->id]))
            ->assertSessionHasErrors('bande_id');

        $this->assertDatabaseCount('activites', 0);
    }

    public function test_la_date_doit_etre_dans_la_periode_de_la_bande(): void
    {
        $this->actingAs($this->agent);

        $this->post('/activites', $this->donnees(['date_activite' => $this->jour(1)]))
            ->assertSessionHasErrors('date_activite');
        $this->post('/activites', $this->donnees(['date_activite' => $this->jour(-31)]))
            ->assertSessionHasErrors('date_activite');
        $this->assertDatabaseCount('activites', 0);

        $this->post('/activites', $this->donnees(['date_activite' => $this->jour(-30)]))->assertSessionHasNoErrors();
        $this->post('/activites', $this->donnees(['date_activite' => $this->jour(0)]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('activites', 2);
    }

    public function test_un_type_hors_liste_ou_une_description_vide_est_refuse(): void
    {
        $this->actingAs($this->agent)
            ->post('/activites', $this->donnees(['type' => 'peinture', 'description' => '']))
            ->assertSessionHasErrors(['type', 'description']);

        $this->assertDatabaseCount('activites', 0);
    }

    public function test_la_table_des_activites_n_a_pas_de_colonne_cout(): void
    {
        $this->assertFalse(Schema::hasColumn('activites', 'cout'));
    }

    public function test_un_responsable_modifie_une_activite_sans_changer_la_bande_ni_l_auteur(): void
    {
        $activite = $this->activite();
        $autreBande = $this->creerBande(['code' => 'B-AUTRE']);

        $this->actingAs($this->responsable)
            ->put("/activites/{$activite->id}", [
                'type' => 'traitement',
                'date_activite' => $this->jour(-2),
                'description' => 'Traitement preventif',
                'bande_id' => $autreBande->id,
                'user_id' => 999,
            ])
            ->assertRedirect('/activites');

        $activite->refresh();
        $this->assertSame('traitement', $activite->type);
        $this->assertSame('Traitement preventif', $activite->description);
        $this->assertSame($this->bande->id, $activite->bande_id);
        $this->assertSame($this->agent->id, $activite->user_id);
    }

    public function test_un_agent_ne_peut_pas_modifier(): void
    {
        $activite = $this->activite();

        $this->actingAs($this->agent);

        $this->get("/activites/{$activite->id}/modifier")->assertForbidden();
        $this->put("/activites/{$activite->id}", $this->donnees())->assertForbidden();
        $this->assertSame('nettoyage', $activite->fresh()->type);
    }

    public function test_une_activite_d_une_autre_ferme_est_introuvable(): void
    {
        $autre = Exploitation::factory()->create();
        $etrangere = Activite::factory()->create(['exploitation_id' => $autre->id, 'type' => 'nettoyage']);

        $this->actingAs($this->responsable);

        $this->get("/activites/{$etrangere->id}/modifier")->assertNotFound();
        $this->put("/activites/{$etrangere->id}", $this->donnees())->assertNotFound();
        $this->assertSame('nettoyage', $etrangere->fresh()->type);
    }

    public function test_un_admin_n_a_pas_acces_aux_activites(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/activites')
            ->assertForbidden();
    }

    public function test_une_ferme_inactive_ne_peut_pas_enregistrer_d_activite(): void
    {
        $this->ferme->update(['statut' => 'inactive']);

        $this->actingAs($this->agent);

        $this->get('/activites')->assertOk();
        $this->post('/activites', $this->donnees())->assertSessionHas('erreur');
        $this->assertDatabaseCount('activites', 0);
    }

    public function test_une_activite_d_une_bande_terminee_ne_se_modifie_plus(): void
    {
        $activite = $this->activite();
        $this->bande->update(['statut' => 'terminee', 'date_fin_reelle' => $this->jour(-1)]);

        $this->actingAs($this->responsable)
            ->put("/activites/{$activite->id}", [
                'type' => 'traitement',
                'date_activite' => $this->jour(-5),
                'description' => 'Modification interdite',
            ])
            ->assertSessionHasErrors('bande_id');

        $this->assertSame('Nettoyage initial', $activite->fresh()->description);
    }

    public function test_la_liste_est_filtree_et_isolee_par_ferme(): void
    {
        $this->bande->update(['code' => 'B-ALPHA']);
        $seconde = $this->creerBande(['code' => 'B-BETA']);
        $this->activite();
        $this->activite(['bande_id' => $seconde->id]);

        $autre = Exploitation::factory()->create();
        $etrangere = BandeElevage::factory()->create(['exploitation_id' => $autre->id, 'code' => 'B-GAMMA']);
        Activite::factory()->create(['exploitation_id' => $autre->id, 'bande_id' => $etrangere->id]);

        $this->actingAs($this->agent);

        $this->get('/activites')
            ->assertOk()
            ->assertSee('B-ALPHA')
            ->assertSee('B-BETA')
            ->assertDontSee('B-GAMMA');

        $this->get('/activites?bande=' . $this->bande->id)
            ->assertOk()
            ->assertSee('<td>B-ALPHA</td>', false)
            ->assertDontSee('<td>B-BETA</td>', false);
    }
}