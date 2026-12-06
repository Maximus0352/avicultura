<?php

namespace Tests\Feature;

use App\Models\BandeElevage;
use App\Models\Exploitation;
use App\Models\Mortalite;
use App\Models\OperationFinanciere;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use DatabaseTransactions;

    private Exploitation $ferme;
    private User $responsable;
    private BandeElevage $bande;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->ferme = Exploitation::factory()->create();
        $this->responsable = User::factory()->responsable()->create(['exploitation_id' => $this->ferme->id]);
        $this->bande = BandeElevage::factory()->create([
            'exploitation_id' => $this->ferme->id,
            'statut' => 'en_cours',
            'effectif_initial' => 500,
        ]);
    }

    public function test_les_indicateurs_du_responsable_sont_calcules(): void
    {
        Mortalite::factory()->create(['exploitation_id' => $this->ferme->id, 'bande_id' => $this->bande->id, 'quantite' => 25, 'date_mortalite' => now()->toDateString()]);
        Vente::factory()->create(['exploitation_id' => $this->ferme->id, 'bande_id' => $this->bande->id, 'nombre_sujets' => 100]);

        $reponse = $this->actingAs($this->responsable)->get('/tableau-de-bord')->assertOk();
        $stats = $reponse->viewData('stats');

        $this->assertSame(1, $stats['poulaillers']);
        $this->assertSame(1, $stats['bandes_en_cours']);
        $this->assertSame(375, $stats['effectif_vivant']);
        $this->assertEquals(5.0, $stats['taux_mortalite']);
        $this->assertEquals(37.5, $stats['taux_occupation']);
        $reponse->assertSee('375')->assertSee('5,00 %')->assertSee('37,5 %');
    }

    public function test_le_solde_respecte_la_periode(): void
    {
        $this->bande->update(['statut' => 'en_cours']);
        OperationFinanciere::factory()->create(['exploitation_id' => $this->ferme->id, 'type' => 'recette', 'categorie' => 'autre', 'montant' => 500000, 'date_operation' => now()->toDateString()]);
        OperationFinanciere::factory()->create(['exploitation_id' => $this->ferme->id, 'type' => 'depense', 'categorie' => 'aliment', 'montant' => 200000, 'date_operation' => now()->toDateString()]);
        OperationFinanciere::factory()->create(['exploitation_id' => $this->ferme->id, 'type' => 'depense', 'categorie' => 'autre', 'montant' => 999999, 'date_operation' => now()->subMonths(3)->toDateString()]);

        $this->actingAs($this->responsable);

        $this->assertEquals(300000.0, $this->get('/tableau-de-bord')->viewData('stats')['finances']['solde']);

        $ancien = $this->get('/tableau-de-bord?du=' . now()->subMonths(4)->toDateString() . '&au=' . now()->subMonths(2)->toDateString());
        $this->assertEquals(-999999.0, $ancien->viewData('stats')['finances']['solde']);
    }

    public function test_les_chiffres_sont_isoles_par_ferme(): void
    {
        $autre = Exploitation::factory()->create();
        BandeElevage::factory()->create(['exploitation_id' => $autre->id, 'statut' => 'en_cours']);

        $stats = $this->actingAs($this->responsable)->get('/tableau-de-bord')->viewData('stats');

        $this->assertSame(1, $stats['bandes_en_cours']);
    }

    public function test_les_chiffres_sont_mis_en_cache(): void
    {
        $this->actingAs($this->responsable);

        $this->assertSame(1, $this->get('/tableau-de-bord')->viewData('stats')['bandes_en_cours']);

        DB::table('bandes_elevage')->where('id', $this->bande->id)->update(['statut' => 'terminee']);

        $this->assertSame(1, $this->get('/tableau-de-bord')->viewData('stats')['bandes_en_cours']);
    }

    public function test_une_ecriture_invalide_le_cache(): void
    {
        $this->actingAs($this->responsable);

        $this->assertSame(0, $this->get('/tableau-de-bord')->viewData('stats')['alertes_actives']);

        $this->bande->update(['effectif_initial' => 400]);
        $this->assertSame(400, $this->get('/tableau-de-bord')->viewData('stats')['effectif_vivant']);

        Mortalite::factory()->create(['exploitation_id' => $this->ferme->id, 'bande_id' => $this->bande->id, 'quantite' => 40, 'date_mortalite' => now()->toDateString()]);
        $this->assertSame(360, $this->get('/tableau-de-bord')->viewData('stats')['effectif_vivant']);
    }

    public function test_le_cache_d_une_ferme_n_est_pas_invalide_par_une_autre(): void
    {
        $versionAvant = \App\Services\DashboardCache::version($this->ferme->id);

        $autre = Exploitation::factory()->create();
        BandeElevage::factory()->create(['exploitation_id' => $autre->id, 'statut' => 'en_cours']);

        $this->assertSame($versionAvant, \App\Services\DashboardCache::version($this->ferme->id));
        $this->assertNotSame('0', \App\Services\DashboardCache::version($autre->id));
    }

    public function test_l_agent_voit_son_tableau_sans_donnees_financieres(): void
    {
        $agent = User::factory()->agent()->create(['exploitation_id' => $this->ferme->id]);

        $this->actingAs($agent)
            ->get('/tableau-de-bord')
            ->assertOk()
            ->assertSee('Bandes en cours')
            ->assertSee($this->bande->code)
            ->assertDontSee('Solde');
    }

    public function test_l_admin_voit_les_totaux_de_la_plateforme(): void
    {
        Exploitation::factory()->inactive()->create();

        $stats = $this->actingAs(User::factory()->admin()->create())
            ->get('/tableau-de-bord')
            ->assertOk()
            ->viewData('stats');

        $this->assertGreaterThanOrEqual(2, $stats['exploitations']);
        $this->assertGreaterThanOrEqual(1, $stats['inactives']);
        $this->assertSame($stats['exploitations'], $stats['actives'] + $stats['inactives']);
    }
}