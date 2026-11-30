<?php

namespace Tests\Feature;

use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\MouvementStock;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use DatabaseTransactions;

    private Exploitation $ferme;
    private User $responsable;
    private StockService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ferme = Exploitation::factory()->create();
        $this->responsable = User::factory()->responsable()->create(['exploitation_id' => $this->ferme->id]);
        $this->service = app(StockService::class);
        $this->actingAs($this->responsable);
    }

    private function intrant(array $surcharge = []): Intrant
    {
        return Intrant::factory()->create(array_merge([
            'exploitation_id' => $this->ferme->id,
            'stock_actuel' => 500,
            'seuil_critique' => 50,
        ], $surcharge));
    }

    private function refuse(callable $action, string $champ): void
    {
        try {
            $action();
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($champ, $exception->errors());

            return;
        }

        $this->fail('Une ValidationException etait attendue.');
    }

    public function test_une_entree_augmente_le_stock_et_trace_le_mouvement(): void
    {
        $intrant = $this->intrant();

        $mouvement = $this->service->entree($this->responsable, $intrant, 100, 'Livraison');

        $this->assertSame('600.000', $intrant->fresh()->stock_actuel);
        $this->assertSame('entree', $mouvement->type);
        $this->assertSame('100.000', $mouvement->quantite);
        $this->assertSame('Livraison', $mouvement->motif);
        $this->assertSame($this->responsable->id, $mouvement->user_id);
        $this->assertSame($this->ferme->id, $mouvement->exploitation_id);
        $this->assertNull($mouvement->sens_ajustement);
    }

    public function test_une_sortie_diminue_le_stock(): void
    {
        $intrant = $this->intrant();

        $this->service->sortie($this->responsable, $intrant, 120);

        $this->assertSame('380.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseHas('mouvements_stock', ['intrant_id' => $intrant->id, 'type' => 'sortie', 'quantite' => '120.000']);
    }

    public function test_une_sortie_superieure_au_stock_est_refusee_sans_trace(): void
    {
        $intrant = $this->intrant();

        $this->refuse(fn () => $this->service->sortie($this->responsable, $intrant, 500.001), 'quantite');

        $this->assertSame('500.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseCount('mouvements_stock', 0);

        $this->service->sortie($this->responsable, $intrant, 500);

        $this->assertSame('0.000', $intrant->fresh()->stock_actuel);
    }

    public function test_les_cinq_derniers_sacs_ne_peuvent_etre_retires_qu_une_fois(): void
    {
        $intrant = $this->intrant(['stock_actuel' => 5, 'unite' => 'sac']);

        $this->service->sortie($this->responsable, $intrant, 5);
        $this->refuse(fn () => $this->service->sortie($this->responsable, $intrant, 5), 'quantite');

        $this->assertSame('0.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseCount('mouvements_stock', 1);
    }

    public function test_un_ajustement_exige_un_sens_et_respecte_le_stock(): void
    {
        $intrant = $this->intrant(['stock_actuel' => 10]);

        $hausse = $this->service->ajustement($this->responsable, $intrant, 4, 'augmentation', 'Inventaire');
        $this->assertSame('ajustement', $hausse->type);
        $this->assertSame('augmentation', $hausse->sens_ajustement);
        $this->assertSame('14.000', $intrant->fresh()->stock_actuel);

        $this->service->ajustement($this->responsable, $intrant, 6, 'diminution', 'Perte');
        $this->assertSame('8.000', $intrant->fresh()->stock_actuel);

        $this->refuse(fn () => $this->service->ajustement($this->responsable, $intrant, 9, 'diminution', 'Perte'), 'quantite');
        $this->assertSame('8.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseCount('mouvements_stock', 2);
    }

    public function test_un_ajustement_sans_motif_ou_avec_un_sens_invalide_est_refuse(): void
    {
        $intrant = $this->intrant();

        $this->refuse(fn () => $this->service->ajustement($this->responsable, $intrant, 1, 'augmentation', '  '), 'motif');
        $this->refuse(fn () => $this->service->ajustement($this->responsable, $intrant, 1, 'autre', 'Test'), 'sens_ajustement');

        $this->assertSame('500.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseCount('mouvements_stock', 0);
    }

    public function test_une_quantite_nulle_ou_negative_est_refusee(): void
    {
        $intrant = $this->intrant();

        foreach ([0, -5, '0', '-0.5'] as $quantite) {
            $this->refuse(fn () => $this->service->entree($this->responsable, $intrant, $quantite), 'quantite');
            $this->refuse(fn () => $this->service->sortie($this->responsable, $intrant, $quantite), 'quantite');
        }

        $this->assertSame('500.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseCount('mouvements_stock', 0);
    }

    public function test_un_intrant_inactif_refuse_tout_mouvement(): void
    {
        $intrant = $this->intrant(['actif' => false]);

        $this->refuse(fn () => $this->service->entree($this->responsable, $intrant, 10), 'intrant_id');
        $this->refuse(fn () => $this->service->sortie($this->responsable, $intrant, 10), 'intrant_id');

        $this->assertSame('500.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseCount('mouvements_stock', 0);
    }

    public function test_les_decimales_ne_derivent_pas(): void
    {
        $intrant = $this->intrant(['stock_actuel' => 10]);

        foreach (range(1, 3) as $unused) {
            $this->service->sortie($this->responsable, $intrant, '0.125');
        }

        $this->assertSame('9.625', $intrant->fresh()->stock_actuel);

        $this->service->entree($this->responsable, $intrant, '0.375');
        $this->assertSame('10.000', $intrant->fresh()->stock_actuel);
    }

    public function test_la_base_refuse_un_stock_negatif_meme_sans_le_service(): void
    {
        $intrant = $this->intrant(['stock_actuel' => 5]);

        try {
            DB::update('update intrants set stock_actuel = stock_actuel - 6 where id = ?', [$intrant->id]);
            $this->fail('La contrainte CHECK aurait du refuser la valeur.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('intrants_stock_non_negatif', $exception->getMessage());
        }

        $this->assertSame('5.000', $intrant->fresh()->stock_actuel);
    }

    public function test_un_echec_d_insertion_du_mouvement_restaure_le_stock(): void
    {
        $intrant = $this->intrant();

        try {
            $this->service->sortie($this->responsable, $intrant, 100, null, 999999999);
            $this->fail('Une QueryException etait attendue.');
        } catch (QueryException $exception) {
            $this->assertNotEmpty($exception->getMessage());
        }

        $this->assertSame('500.000', $intrant->fresh()->stock_actuel);
        $this->assertDatabaseCount('mouvements_stock', 0);
    }

    public function test_un_intrant_d_une_autre_ferme_est_introuvable(): void
    {
        $autre = Exploitation::factory()->create();
        $etranger = Intrant::withoutEvents(
            fn () => Intrant::factory()->create(['exploitation_id' => $autre->id, 'stock_actuel' => 500])
        );

        $this->refuse(fn () => $this->service->sortie($this->responsable, $etranger, 10), 'intrant_id');
        $this->refuse(fn () => $this->service->entree($this->responsable, $etranger, 10), 'intrant_id');

        $this->assertSame('500.000', Intrant::withoutGlobalScopes()->find($etranger->id)->stock_actuel);
        $this->assertDatabaseCount('mouvements_stock', 0);
    }

    public function test_un_intrant_est_critique_quand_le_stock_atteint_le_seuil(): void
    {
        $this->assertTrue($this->intrant(['stock_actuel' => 49, 'seuil_critique' => 50])->estCritique());
        $this->assertTrue($this->intrant(['stock_actuel' => 50, 'seuil_critique' => 50])->estCritique());
        $this->assertFalse($this->intrant(['stock_actuel' => 50.001, 'seuil_critique' => 50])->estCritique());
        $this->assertTrue($this->intrant(['stock_actuel' => 0, 'seuil_critique' => 0])->estCritique());
    }
}