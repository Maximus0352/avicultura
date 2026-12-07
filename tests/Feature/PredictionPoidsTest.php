<?php

namespace Tests\Feature;

use App\Models\BandeElevage;
use App\Models\Exploitation;
use App\Models\Pesee;
use App\Models\User;
use App\Services\PredictionPoidsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PredictionPoidsTest extends TestCase
{
    use DatabaseTransactions;

    private Exploitation $ferme;
    private User $responsable;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ferme = Exploitation::factory()->create();
        $this->responsable = User::factory()->responsable()->create(['exploitation_id' => $this->ferme->id]);
    }

    private function service(): PredictionPoidsService
    {
        return app(PredictionPoidsService::class);
    }

    private function bande(int $debut = -30, string $statut = 'en_cours'): BandeElevage
    {
        return BandeElevage::factory()->create([
            'exploitation_id' => $this->ferme->id,
            'statut' => $statut,
            'effectif_initial' => 500,
            'date_debut' => now()->addDays($debut)->toDateString(),
            'date_fin_prevue' => now()->addDays(30)->toDateString(),
        ]);
    }

    private function pesee(BandeElevage $bande, int $jours, float $poids): void
    {
        Pesee::factory()->create([
            'exploitation_id' => $this->ferme->id,
            'bande_id' => $bande->id,
            'user_id' => $this->responsable->id,
            'date_pesee' => now()->addDays($jours)->toDateString(),
            'nombre_sujets' => 20,
            'poids_moyen' => $poids,
        ]);
    }

    public function test_le_fichier_du_modele_est_coherent(): void
    {
        $modele = json_decode(file_get_contents(config('ml.modele')), true);
        $colonnes = $modele['degre'] + 2;

        $this->assertSame(1, $modele['version']);
        $this->assertCount($colonnes, $modele['mu']);
        $this->assertCount($colonnes, $modele['sigma']);
        $this->assertCount($colonnes + 1, $modele['beta']);

        foreach ($modele['sigma'] as $ecart) {
            $this->assertGreaterThan(0, $ecart);
        }
    }

    public function test_php_reproduit_les_predictions_de_python(): void
    {
        $exemples = json_decode(file_get_contents(base_path('ml/exemples_parite.json')), true);

        $this->assertNotEmpty($exemples);

        foreach ($exemples as $exemple) {
            $this->assertEqualsWithDelta(
                $exemple['poids_predit'],
                $this->service()->predire($exemple['age_jours'], $exemple['taux_remplissage'], $exemple['mortalite_cumulee_pct']),
                1e-6
            );
        }
    }

    public function test_le_poids_prevu_croit_avec_l_age_et_reste_plausible(): void
    {
        $precedent = $this->service()->predire(10, 0.75, 2);

        foreach ([14, 21, 28, 35, 42] as $age) {
            $courant = $this->service()->predire($age, 0.75, 2);
            $this->assertGreaterThan($precedent, $courant);
            $precedent = $courant;
        }

        $this->assertGreaterThan(1.5, $precedent);
        $this->assertLessThan(4.0, $precedent);
    }

    public function test_le_modele_apprend_le_sens_des_effets(): void
    {
        $this->assertLessThan($this->service()->predire(35, 0.75, 1), $this->service()->predire(35, 0.75, 8));
        $this->assertLessThan($this->service()->predire(35, 0.55, 3), $this->service()->predire(35, 0.95, 3));
    }

    public function test_la_fiche_de_la_bande_affiche_reel_et_prevu(): void
    {
        $bande = $this->bande();
        $this->pesee($bande, -2, 1.4);

        $reponse = $this->actingAs($this->responsable)
            ->get("/bandes/{$bande->id}")
            ->assertOk()
            ->assertSee('Poids moyen : réel et prévu')
            ->assertSee('Poids attendu');

        $prediction = $reponse->viewData('prediction');
        $this->assertCount(1, $prediction['lignes']);
        $this->assertSame(28, $prediction['lignes'][0]['age']);
        $this->assertNotNull($prediction['lignes'][0]['predit']);
        $this->assertNotNull($prediction['futur']);
        $this->assertGreaterThan($prediction['futur']['maintenant'], $prediction['futur']['dans_7_jours']);
    }

    public function test_un_agent_voit_aussi_la_prediction(): void
    {
        $bande = $this->bande();
        $agent = User::factory()->agent()->create(['exploitation_id' => $this->ferme->id]);

        $this->actingAs($agent)
            ->get("/bandes/{$bande->id}")
            ->assertOk()
            ->assertSee('Poids moyen : réel et prévu');
    }

    public function test_sans_fichier_de_modele_la_page_fonctionne_sans_la_section(): void
    {
        $bande = $this->bande();
        config(['ml.modele' => base_path('ml/inexistant.json')]);

        $reponse = $this->actingAs($this->responsable)->get("/bandes/{$bande->id}");

        $reponse->assertOk()->assertDontSee('Poids moyen : réel et prévu');
        $this->assertNull($reponse->viewData('prediction'));
    }

    public function test_une_bande_planifiee_n_a_pas_de_prediction(): void
    {
        $bande = $this->bande(5, 'planifiee');

        $this->assertNull($this->actingAs($this->responsable)->get("/bandes/{$bande->id}")->viewData('prediction'));
    }

    public function test_un_age_hors_de_la_plage_d_entrainement_n_est_pas_predit(): void
    {
        $bande = $this->bande(-80);
        $this->pesee($bande, -5, 3.0);

        $prediction = $this->actingAs($this->responsable)->get("/bandes/{$bande->id}")->viewData('prediction');

        $this->assertSame(75, $prediction['lignes'][0]['age']);
        $this->assertNull($prediction['lignes'][0]['predit']);
        $this->assertNull($prediction['lignes'][0]['ecart']);
        $this->assertNull($prediction['futur']);
    }

    public function test_une_croissance_en_retard_est_signalee(): void
    {
        $bande = $this->bande();
        $this->pesee($bande, -2, 0.5);

        $reponse = $this->actingAs($this->responsable)
            ->get("/bandes/{$bande->id}")
            ->assertOk()
            ->assertSee('Croissance en retard sur le modèle');

        $this->assertTrue($reponse->viewData('prediction')['retard']);
    }
}