<?php

namespace Tests\Feature;

use App\Events\StockModifie;
use App\Models\Alerte;
use App\Models\BandeElevage;
use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\User;
use App\Notifications\StockCritiqueNotification;
use App\Services\AlerteService;
use App\Services\StockService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AlerteTest extends TestCase
{
    use DatabaseTransactions;

    private Exploitation $ferme;
    private User $responsable;
    private User $agent;
    private Intrant $intrant;
    private StockService $stock;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->ferme = Exploitation::factory()->create();
        $this->responsable = User::factory()->responsable()->create(['exploitation_id' => $this->ferme->id]);
        $this->agent = User::factory()->agent()->create(['exploitation_id' => $this->ferme->id]);
        $this->intrant = $this->creerIntrant();
        $this->stock = app(StockService::class);
    }

    private function creerIntrant(array $surcharge = []): Intrant
    {
        return Intrant::factory()->create(array_merge([
            'exploitation_id' => $this->ferme->id,
            'nom' => 'Mais concasse',
            'categorie' => 'aliment',
            'unite' => 'kg',
            'stock_actuel' => 60,
            'seuil_critique' => 50,
            'actif' => true,
        ], $surcharge));
    }

    private function alertes()
    {
        return Alerte::withoutGlobalScopes()->where('intrant_id', $this->intrant->id);
    }

    private function alerte(array $surcharge = []): Alerte
    {
        return Alerte::factory()->create(array_merge([
            'exploitation_id' => $this->ferme->id,
            'intrant_id' => $this->intrant->id,
        ], $surcharge));
    }

    public function test_une_sortie_qui_atteint_le_seuil_cree_une_alerte(): void
    {
        $this->actingAs($this->responsable);

        $this->stock->sortie($this->responsable, $this->intrant, 10);

        $alerte = $this->alertes()->firstOrFail();
        $this->assertSame('stock_critique', $alerte->type);
        $this->assertSame('non_lue', $alerte->statut);
        $this->assertSame($this->ferme->id, $alerte->exploitation_id);
        $this->assertNull($alerte->date_resolution);
        $this->assertStringContainsString('Mais concasse', $alerte->message);
    }

    public function test_un_stock_au_dessus_du_seuil_ne_cree_pas_d_alerte(): void
    {
        $this->actingAs($this->responsable);

        $this->stock->sortie($this->responsable, $this->intrant, 9.999);

        $this->assertSame(0, $this->alertes()->count());
        Notification::assertNothingSent();
    }

    public function test_un_intrant_n_a_jamais_deux_alertes_actives_et_le_responsable_n_est_prevenu_qu_une_fois(): void
    {
        $this->actingAs($this->responsable);

        $this->stock->sortie($this->responsable, $this->intrant, 10);
        $this->stock->sortie($this->responsable, $this->intrant, 5);
        $this->stock->sortie($this->responsable, $this->intrant, 5);

        $this->assertSame(1, $this->alertes()->count());
        Notification::assertSentToTimes($this->responsable, StockCritiqueNotification::class, 1);
    }

    public function test_l_evaluation_est_idempotente(): void
    {
        DB::table('intrants')->where('id', $this->intrant->id)->update(['stock_actuel' => 20]);
        $service = app(AlerteService::class);

        $this->assertNotNull($service->evaluer($this->intrant->id));
        $this->assertNull($service->evaluer($this->intrant->id));
        $this->assertNull($service->evaluer($this->intrant->id));

        $this->assertSame(1, $this->alertes()->count());
    }

    public function test_l_alerte_est_resolue_automatiquement_quand_le_stock_remonte(): void
    {
        $this->actingAs($this->responsable);

        $this->stock->sortie($this->responsable, $this->intrant, 20);
        $this->assertSame('non_lue', $this->alertes()->firstOrFail()->statut);

        $this->stock->entree($this->responsable, $this->intrant, 100);

        $alerte = $this->alertes()->firstOrFail();
        $this->assertSame('resolue', $alerte->statut);
        $this->assertNotNull($alerte->date_resolution);
        $this->assertSame(1, $this->alertes()->count());
    }

    public function test_une_alerte_lue_reste_active_et_evite_un_doublon(): void
    {
        $this->actingAs($this->responsable);

        $this->stock->sortie($this->responsable, $this->intrant, 20);
        $alerte = $this->alertes()->firstOrFail();
        $this->patch("/alertes/{$alerte->id}/lue");

        $this->stock->sortie($this->responsable, $this->intrant, 5);

        $this->assertSame(1, $this->alertes()->count());
        $this->assertSame('lue', $alerte->fresh()->statut);
    }

    public function test_une_nouvelle_alerte_apparait_apres_resolution_et_l_ancienne_est_conservee(): void
    {
        $this->actingAs($this->responsable);

        $this->stock->sortie($this->responsable, $this->intrant, 20);
        $this->stock->entree($this->responsable, $this->intrant, 100);
        $this->stock->sortie($this->responsable, $this->intrant, 100);

        $statuts = $this->alertes()->orderBy('id')->pluck('statut')->all();
        $this->assertSame(['resolue', 'non_lue'], $statuts);
        Notification::assertSentToTimes($this->responsable, StockCritiqueNotification::class, 2);
    }

    public function test_une_operation_annulee_ne_cree_ni_alerte_ni_notification(): void
    {
        $this->actingAs($this->responsable);

        try {
            DB::transaction(function () {
                $this->stock->sortie($this->responsable, $this->intrant, 20);

                throw new \RuntimeException('annule');
            });
        } catch (\RuntimeException $exception) {
            $this->assertSame('annule', $exception->getMessage());
        }

        $this->assertSame('60.000', $this->intrant->fresh()->stock_actuel);
        $this->assertSame(0, $this->alertes()->count());
        Notification::assertNothingSent();
    }

    public function test_l_alerte_n_est_creee_qu_apres_le_commit(): void
    {
        $this->actingAs($this->responsable);

        DB::transaction(function () {
            $this->stock->sortie($this->responsable, $this->intrant, 20);

            $this->assertSame(0, $this->alertes()->count());
        });

        $this->assertSame(1, $this->alertes()->count());
    }

    public function test_la_creation_d_un_intrant_sans_stock_cree_une_alerte_mais_pas_avec_un_stock_suffisant(): void
    {
        $donnees = [
            'categorie' => 'aliment',
            'unite' => 'kg',
            'seuil_critique' => 50,
            'prix_unitaire' => 100,
        ];

        $this->actingAs($this->responsable);

        $this->post('/intrants', $donnees + ['nom' => 'Vide', 'stock_initial' => 0])->assertSessionHasNoErrors();
        $this->post('/intrants', $donnees + ['nom' => 'Plein', 'stock_initial' => 100])->assertSessionHasNoErrors();

        $vide = Intrant::where('nom', 'Vide')->firstOrFail();
        $plein = Intrant::where('nom', 'Plein')->firstOrFail();

        $this->assertSame(1, Alerte::where('intrant_id', $vide->id)->count());
        $this->assertSame(0, Alerte::where('intrant_id', $plein->id)->count());
    }

    public function test_la_modification_du_seuil_cree_puis_resout_l_alerte(): void
    {
        $this->actingAs($this->responsable);

        $this->put("/intrants/{$this->intrant->id}", [
            'nom' => 'Mais concasse',
            'categorie' => 'aliment',
            'unite' => 'kg',
            'seuil_critique' => 60,
            'prix_unitaire' => 100,
        ])->assertSessionHasNoErrors();

        $this->assertSame(['non_lue'], $this->alertes()->pluck('statut')->all());

        $this->put("/intrants/{$this->intrant->id}", [
            'nom' => 'Mais concasse',
            'categorie' => 'aliment',
            'unite' => 'kg',
            'seuil_critique' => 10,
            'prix_unitaire' => 100,
        ])->assertSessionHasNoErrors();

        $this->assertSame(['resolue'], $this->alertes()->pluck('statut')->all());
    }

    public function test_une_distribution_qui_rend_le_stock_critique_cree_une_alerte(): void
    {
        $bande = BandeElevage::factory()->create([
            'exploitation_id' => $this->ferme->id,
            'statut' => 'en_cours',
            'date_debut' => now()->subDays(30)->toDateString(),
            'date_fin_prevue' => now()->addDays(30)->toDateString(),
        ]);

        $this->actingAs($this->agent)
            ->post('/distributions', [
                'bande_id' => $bande->id,
                'intrant_id' => $this->intrant->id,
                'date_distribution' => now()->subDay()->toDateString(),
                'quantite' => 15,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $this->alertes()->count());
    }

    public function test_seuls_les_responsables_actifs_de_la_ferme_sont_notifies_par_courriel(): void
    {
        $second = User::factory()->responsable()->create(['exploitation_id' => $this->ferme->id]);
        $inactif = User::factory()->responsable()->inactif()->create(['exploitation_id' => $this->ferme->id]);
        $autreFerme = Exploitation::factory()->create();
        $etranger = User::factory()->responsable()->create(['exploitation_id' => $autreFerme->id]);

        $this->actingAs($this->responsable);

        $this->stock->sortie($this->responsable, $this->intrant, 20);

        Notification::assertSentTo(
            $this->responsable,
            StockCritiqueNotification::class,
            fn ($notification, $canaux) => $canaux === ['mail']
        );
        Notification::assertSentTo($second, StockCritiqueNotification::class);
        Notification::assertNotSentTo($inactif, StockCritiqueNotification::class);
        Notification::assertNotSentTo($etranger, StockCritiqueNotification::class);
        Notification::assertNotSentTo($this->agent, StockCritiqueNotification::class);
    }

    public function test_le_courriel_est_en_file_d_attente_et_contient_le_message(): void
    {
        $alerte = $this->alerte(['message' => 'Stock critique : Mais concasse (20 kg, seuil 50 kg)']);
        $notification = new StockCritiqueNotification($alerte);

        $this->assertInstanceOf(ShouldQueue::class, $notification);
        $this->assertSame(['mail'], $notification->via($this->responsable));

        $mail = $notification->toMail($this->responsable);

        $this->assertSame('Avicultura : stock critique', $mail->subject);
        $this->assertContains('Stock critique : Mais concasse (20 kg, seuil 50 kg)', $mail->introLines);
    }

    public function test_la_liste_affiche_toutes_les_alertes_par_defaut_et_se_filtre(): void
    {
        $this->alerte(['message' => 'Alerte active A']);
        $this->alerte(['message' => 'Alerte lue C', 'statut' => 'lue']);
        Alerte::factory()->resolue()->create([
            'exploitation_id' => $this->ferme->id,
            'intrant_id' => $this->intrant->id,
            'message' => 'Alerte resolue B',
        ]);
        $autre = Exploitation::factory()->create();
        Alerte::factory()->create(['exploitation_id' => $autre->id, 'message' => 'Alerte etrangere']);

        $this->actingAs($this->responsable);

        $this->get('/alertes')
            ->assertOk()
            ->assertSee('Alerte active A')
            ->assertSee('Alerte lue C')
            ->assertSee('Alerte resolue B')
            ->assertDontSee('Alerte etrangere');

        $this->get('/alertes?statut=actives')
            ->assertOk()
            ->assertSee('Alerte active A')
            ->assertSee('Alerte lue C')
            ->assertDontSee('Alerte resolue B');

        $this->get('/alertes?statut=resolue')
            ->assertOk()
            ->assertSee('Alerte resolue B')
            ->assertDontSee('Alerte active A');

        $this->get('/alertes?statut=nimporte')
            ->assertOk()
            ->assertSee('Alerte active A')
            ->assertSee('Alerte resolue B');
    }

    public function test_une_alerte_resolue_par_une_entree_reste_visible_dans_la_liste(): void
    {
        $this->actingAs($this->responsable);

        $this->stock->sortie($this->responsable, $this->intrant, 20);
        $this->stock->entree($this->responsable, $this->intrant, 100);

        $this->get('/alertes')
            ->assertOk()
            ->assertSee('Mais concasse')
            ->assertSee('Résolue');
    }

    public function test_un_agent_consulte_les_alertes_sans_pouvoir_les_marquer(): void
    {
        $alerte = $this->alerte(['message' => 'Alerte active A']);

        $this->actingAs($this->agent);

        $this->get('/alertes')
            ->assertOk()
            ->assertSee('Alerte active A')
            ->assertDontSee('Marquer comme lue');
        $this->patch("/alertes/{$alerte->id}/lue")->assertForbidden();

        $this->assertSame('non_lue', $alerte->fresh()->statut);
    }

    public function test_un_responsable_marque_une_alerte_comme_lue(): void
    {
        $alerte = $this->alerte();

        $this->actingAs($this->responsable);

        $this->patch("/alertes/{$alerte->id}/lue")
            ->assertRedirect('/alertes')
            ->assertSessionHas('succes');

        $alerte->refresh();
        $this->assertSame('lue', $alerte->statut);
        $this->assertNull($alerte->date_resolution);

        $this->patch("/alertes/{$alerte->id}/lue")->assertSessionHas('erreur');
        $this->assertSame('lue', $alerte->fresh()->statut);
    }

    public function test_une_alerte_resolue_ne_peut_pas_etre_marquee_comme_lue(): void
    {
        $alerte = Alerte::factory()->resolue()->create([
            'exploitation_id' => $this->ferme->id,
            'intrant_id' => $this->intrant->id,
        ]);

        $this->actingAs($this->responsable)
            ->patch("/alertes/{$alerte->id}/lue")
            ->assertSessionHas('erreur');

        $this->assertSame('resolue', $alerte->fresh()->statut);
    }

    public function test_un_admin_n_a_pas_acces_aux_alertes(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/alertes')
            ->assertForbidden();
    }

    public function test_une_alerte_d_une_autre_ferme_est_introuvable(): void
    {
        $autre = Exploitation::factory()->create();
        $etrangere = Alerte::factory()->create(['exploitation_id' => $autre->id]);

        $this->actingAs($this->responsable)
            ->patch("/alertes/{$etrangere->id}/lue")
            ->assertNotFound();

        $this->assertSame('non_lue', $etrangere->fresh()->statut);
    }

    public function test_une_ferme_inactive_ne_peut_pas_marquer_une_alerte(): void
    {
        $alerte = $this->alerte();
        $this->ferme->update(['statut' => 'inactive']);

        $this->actingAs($this->responsable);

        $this->get('/alertes')->assertOk();
        $this->patch("/alertes/{$alerte->id}/lue")->assertSessionHas('erreur');

        $this->assertSame('non_lue', $alerte->fresh()->statut);
    }

    public function test_les_alertes_ne_se_suppriment_ni_ne_se_resolvent_a_la_main(): void
    {
        $alerte = $this->alerte();

        $this->actingAs($this->responsable);

        $this->assertContains($this->delete("/alertes/{$alerte->id}")->getStatusCode(), [404, 405]);
        $this->assertContains($this->post('/alertes', ['message' => 'x'])->getStatusCode(), [404, 405]);
        $this->assertContains($this->patch("/alertes/{$alerte->id}/resolue")->getStatusCode(), [404, 405]);

        $this->assertSame('non_lue', $alerte->fresh()->statut);
        $this->assertSame(1, $this->alertes()->count());
    }

    public function test_desactiver_un_intrant_conserve_ses_alertes(): void
    {
        $alerte = $this->alerte();

        $this->actingAs($this->responsable)->patch("/intrants/{$this->intrant->id}/statut");

        $this->assertFalse($this->intrant->fresh()->actif);
        $this->assertSame('non_lue', $alerte->fresh()->statut);
        $this->assertSame(1, $this->alertes()->count());
    }

    public function test_l_evenement_fonctionne_sans_utilisateur_connecte_comme_dans_un_worker(): void
    {
        DB::table('intrants')->where('id', $this->intrant->id)->update(['stock_actuel' => 20]);

        StockModifie::dispatch($this->intrant->id);

        $alerte = $this->alertes()->firstOrFail();
        $this->assertSame($this->ferme->id, $alerte->exploitation_id);
        $this->assertSame('non_lue', $alerte->statut);
        Notification::assertSentToTimes($this->responsable, StockCritiqueNotification::class, 1);
    }
}