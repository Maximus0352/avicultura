<?php

namespace Tests\Feature;

use App\Models\BandeElevage;
use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\Mortalite;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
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
        $this->responsable = User::factory()->responsable()->create(['exploitation_id' => $this->ferme->id, 'password' => 'Motdepasse1']);
        $this->agent = User::factory()->agent()->create(['exploitation_id' => $this->ferme->id]);
        $this->bande = BandeElevage::factory()->create([
            'exploitation_id' => $this->ferme->id,
            'code' => 'B-ALPHA',
            'statut' => 'en_cours',
            'effectif_initial' => 500,
            'date_debut' => now()->subDays(30)->toDateString(),
            'date_fin_prevue' => now()->addDays(30)->toDateString(),
        ]);
    }

    private function donnees(array $surcharge = []): array
    {
        return array_merge([
            'bande_id' => $this->bande->id,
            'date_mortalite' => now()->subDay()->toDateString(),
            'quantite' => 10,
            'motif' => 'maladie',
        ], $surcharge);
    }

    public function test_un_jeton_est_delivre_avec_des_identifiants_valides(): void
    {
        $this->postJson('/api/v1/jetons', ['email' => $this->responsable->email, 'password' => 'Motdepasse1'])
            ->assertCreated()
            ->assertJsonStructure(['token', 'type']);
    }

    public function test_de_mauvais_identifiants_ou_un_compte_desactive_sont_refuses(): void
    {
        $this->postJson('/api/v1/jetons', ['email' => $this->responsable->email, 'password' => 'faux'])->assertUnauthorized();

        $this->responsable->update(['actif' => false]);
        $this->postJson('/api/v1/jetons', ['email' => $this->responsable->email, 'password' => 'Motdepasse1'])->assertUnauthorized();

        $this->postJson('/api/v1/jetons', [])->assertUnprocessable();
    }

    public function test_un_admin_n_a_pas_acces_a_l_api(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'Motdepasse1']);

        $this->postJson('/api/v1/jetons', ['email' => $admin->email, 'password' => 'Motdepasse1'])->assertForbidden();

        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/bandes')->assertForbidden();
    }

    public function test_sans_jeton_la_reponse_est_401_en_json(): void
    {
        $this->getJson('/api/v1/bandes')->assertUnauthorized()->assertJsonStructure(['message']);
        $this->get('/api/v1/bandes')->assertUnauthorized();
        $this->postJson('/api/v1/mortalites', $this->donnees())->assertUnauthorized();
    }

    public function test_la_liste_des_bandes_est_isolee_et_contient_l_effectif_vivant(): void
    {
        Mortalite::factory()->create(['exploitation_id' => $this->ferme->id, 'bande_id' => $this->bande->id, 'quantite' => 20, 'date_mortalite' => now()->toDateString()]);
        $autre = Exploitation::factory()->create();
        BandeElevage::factory()->create(['exploitation_id' => $autre->id, 'code' => 'B-GAMMA']);

        Sanctum::actingAs($this->agent);

        $this->getJson('/api/v1/bandes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'B-ALPHA')
            ->assertJsonPath('data.0.effectif_vivant', 480)
            ->assertJsonMissing(['code' => 'B-GAMMA']);
    }

    public function test_une_bande_se_consulte_et_celle_d_une_autre_ferme_est_introuvable(): void
    {
        $autre = Exploitation::factory()->create();
        $etrangere = BandeElevage::factory()->create(['exploitation_id' => $autre->id]);

        Sanctum::actingAs($this->responsable);

        $this->getJson("/api/v1/bandes/{$this->bande->id}")
            ->assertOk()
            ->assertJsonPath('data.code', 'B-ALPHA')
            ->assertJsonPath('data.effectif_vivant', 500);
        $this->getJson("/api/v1/bandes/{$etrangere->id}")->assertNotFound();
    }

    public function test_la_liste_des_intrants_est_isolee_et_filtrable(): void
    {
        Intrant::factory()->create(['exploitation_id' => $this->ferme->id, 'nom' => 'Mais', 'stock_actuel' => 5, 'seuil_critique' => 10]);
        Intrant::factory()->create(['exploitation_id' => $this->ferme->id, 'nom' => 'Soja', 'stock_actuel' => 100, 'seuil_critique' => 10]);
        $autre = Exploitation::factory()->create();
        Intrant::factory()->create(['exploitation_id' => $autre->id, 'nom' => 'Etranger']);

        Sanctum::actingAs($this->agent);

        $this->getJson('/api/v1/intrants')->assertOk()->assertJsonCount(2, 'data')->assertJsonMissing(['nom' => 'Etranger']);
        $this->getJson('/api/v1/intrants?critique=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nom', 'Mais')
            ->assertJsonPath('data.0.critique', true);
    }

    public function test_une_mortalite_est_creee_en_201_dans_la_bonne_ferme(): void
    {
        $autre = Exploitation::factory()->create();

        Sanctum::actingAs($this->responsable);

        $this->postJson('/api/v1/mortalites', $this->donnees(['exploitation_id' => $autre->id, 'user_id' => 999]))
            ->assertCreated()
            ->assertJsonPath('data.quantite', 10)
            ->assertJsonPath('data.motif', 'maladie');

        $this->assertDatabaseHas('mortalites', [
            'bande_id' => $this->bande->id,
            'exploitation_id' => $this->ferme->id,
            'user_id' => $this->responsable->id,
        ]);
    }

    public function test_un_agent_peut_declarer_une_mortalite(): void
    {
        Sanctum::actingAs($this->agent);

        $this->postJson('/api/v1/mortalites', $this->donnees())->assertCreated();

        $this->assertDatabaseHas('mortalites', ['user_id' => $this->agent->id]);
    }

    public function test_les_regles_metier_s_appliquent_aussi_a_l_api(): void
    {
        $terminee = BandeElevage::factory()->create(['exploitation_id' => $this->ferme->id, 'statut' => 'terminee']);

        Sanctum::actingAs($this->agent);

        $this->postJson('/api/v1/mortalites', $this->donnees(['quantite' => 501]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantite');
        $this->postJson('/api/v1/mortalites', $this->donnees(['bande_id' => $terminee->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('bande_id');
        $this->postJson('/api/v1/mortalites', $this->donnees(['quantite' => 0, 'motif' => 'autre-motif']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantite', 'motif']);

        $this->assertDatabaseCount('mortalites', 0);
    }

    public function test_une_ferme_inactive_est_en_lecture_seule_via_l_api(): void
    {
        $this->ferme->update(['statut' => 'inactive']);

        Sanctum::actingAs($this->agent);

        $this->getJson('/api/v1/bandes')->assertOk();
        $this->postJson('/api/v1/mortalites', $this->donnees())->assertForbidden();
        $this->assertDatabaseCount('mortalites', 0);
    }

    public function test_un_compte_desactive_apres_l_emission_du_jeton_est_refuse(): void
    {
        $jeton = $this->responsable->createToken('api')->plainTextToken;
        $this->responsable->update(['actif' => false]);

        $this->withToken($jeton)->getJson('/api/v1/bandes')->assertForbidden();
    }

    public function test_un_jeton_revoque_ne_fonctionne_plus(): void
    {
        $jeton = $this->responsable->createToken('api')->plainTextToken;

        $this->withToken($jeton)->getJson('/api/v1/bandes')->assertOk();
        $this->withToken($jeton)->deleteJson('/api/v1/jetons')->assertOk();

        $this->app['auth']->forgetGuards();

        $this->withToken($jeton)->getJson('/api/v1/bandes')->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}