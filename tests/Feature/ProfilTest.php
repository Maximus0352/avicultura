<?php

namespace Tests\Feature;

use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilTest extends TestCase
{
    use DatabaseTransactions;

    private Exploitation $ferme;
    private User $responsable;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->ferme = Exploitation::factory()->create();
        $this->responsable = User::factory()->responsable()->create([
            'exploitation_id' => $this->ferme->id,
            'password' => 'Motdepasse1',
        ]);
    }

    private function avecPhoto(User $utilisateur): void
    {
        Storage::disk('local')->put("photos/{$utilisateur->id}.jpg", 'contenu');
        $utilisateur->forceFill(['photo' => "photos/{$utilisateur->id}.jpg"])->save();
    }

    public function test_chaque_role_ouvre_son_profil_et_un_visiteur_est_redirige(): void
    {
        $this->get('/profil')->assertRedirect('/connexion');

        foreach ([$this->responsable, User::factory()->agent()->create(['exploitation_id' => $this->ferme->id]), User::factory()->admin()->create()] as $utilisateur) {
            $this->actingAs($utilisateur)->get('/profil')->assertOk()->assertSee($utilisateur->nom);
        }
    }

    public function test_le_nom_et_le_courriel_se_modifient_sans_toucher_au_role_ni_a_la_ferme(): void
    {
        $autre = Exploitation::factory()->create();

        $this->actingAs($this->responsable)
            ->put('/profil', ['nom' => 'Nouveau Nom', 'email' => 'nouveau@avicultura.test', 'role' => 'admin', 'exploitation_id' => $autre->id])
            ->assertRedirect('/profil');

        $this->responsable->refresh();
        $this->assertSame('Nouveau Nom', $this->responsable->nom);
        $this->assertSame('nouveau@avicultura.test', $this->responsable->email);
        $this->assertSame('responsable', $this->responsable->role);
        $this->assertSame($this->ferme->id, $this->responsable->exploitation_id);
    }

    public function test_un_courriel_deja_utilise_est_refuse_mais_le_sien_reste_valide(): void
    {
        $autre = User::factory()->agent()->create(['exploitation_id' => $this->ferme->id]);

        $this->actingAs($this->responsable)
            ->put('/profil', ['nom' => 'X', 'email' => $autre->email])
            ->assertSessionHasErrors('email');
        $this->put('/profil', ['nom' => 'X', 'email' => $this->responsable->email])
            ->assertSessionHasNoErrors();
    }

    public function test_le_mot_de_passe_exige_l_ancien_et_une_force_minimale(): void
    {
        $this->actingAs($this->responsable);

        $this->put('/profil/mot-de-passe', ['current_password' => 'faux', 'password' => 'Nouveaumdp2', 'password_confirmation' => 'Nouveaumdp2'])
            ->assertSessionHasErrors('current_password');
        $this->put('/profil/mot-de-passe', ['current_password' => 'Motdepasse1', 'password' => 'abc', 'password_confirmation' => 'abc'])
            ->assertSessionHasErrors('password');
        $this->put('/profil/mot-de-passe', ['current_password' => 'Motdepasse1', 'password' => 'Nouveaumdp2', 'password_confirmation' => 'autre'])
            ->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('Motdepasse1', $this->responsable->fresh()->password));

        $this->put('/profil/mot-de-passe', ['current_password' => 'Motdepasse1', 'password' => 'Nouveaumdp2', 'password_confirmation' => 'Nouveaumdp2'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Nouveaumdp2', $this->responsable->fresh()->password));
    }

    public function test_une_photo_est_recadree_en_jpeg_256_et_enregistree(): void
    {
        $this->actingAs($this->responsable)
            ->post('/profil/photo', ['photo' => UploadedFile::fake()->image('moi.png', 600, 400)])
            ->assertRedirect('/profil')
            ->assertSessionHasNoErrors();

        $chemin = "photos/{$this->responsable->id}.jpg";
        $this->assertSame($chemin, $this->responsable->fresh()->photo);
        Storage::disk('local')->assertExists($chemin);

        $info = getimagesizefromstring(Storage::disk('local')->get($chemin));
        $this->assertSame([256, 256], [$info[0], $info[1]]);
        $this->assertSame('image/jpeg', $info['mime']);
    }

    public function test_un_faux_fichier_ou_un_fichier_trop_gros_est_refuse(): void
    {
        $this->actingAs($this->responsable);

        $this->post('/profil/photo', ['photo' => UploadedFile::fake()->create('x.jpg', 10, 'text/plain')])
            ->assertSessionHasErrors('photo');
        $this->post('/profil/photo', ['photo' => UploadedFile::fake()->image('gros.jpg', 100, 100)->size(3000)])
            ->assertSessionHasErrors('photo');
        $this->post('/profil/photo', [])->assertSessionHasErrors('photo');

        $this->assertNull($this->responsable->fresh()->photo);
    }

    public function test_la_photo_n_est_pas_remplissable_en_masse(): void
    {
        $this->assertFalse((new User())->isFillable('photo'));

        $this->actingAs($this->responsable)->put('/profil', ['nom' => 'X', 'email' => $this->responsable->email, 'photo' => 'photos/piratage.jpg']);

        $this->assertNull($this->responsable->fresh()->photo);
    }

    public function test_la_photo_est_visible_par_soi_la_meme_ferme_et_l_admin_mais_pas_une_autre_ferme(): void
    {
        $this->avecPhoto($this->responsable);

        $collegue = User::factory()->agent()->create(['exploitation_id' => $this->ferme->id]);
        $etranger = User::factory()->responsable()->create(['exploitation_id' => Exploitation::factory()->create()->id]);
        $admin = User::factory()->admin()->create();

        foreach ([$this->responsable, $collegue, $admin] as $lecteur) {
            $this->actingAs($lecteur)->get("/photos/{$this->responsable->id}")->assertOk();
        }

        $this->actingAs($etranger)->get("/photos/{$this->responsable->id}")->assertNotFound();
    }

    public function test_une_photo_absente_ou_pour_un_visiteur_n_est_pas_servie(): void
    {
        $this->get("/photos/{$this->responsable->id}")->assertRedirect('/connexion');

        $this->actingAs($this->responsable)->get("/photos/{$this->responsable->id}")->assertNotFound();
    }

    public function test_la_photo_se_supprime(): void
    {
        $this->avecPhoto($this->responsable);

        $this->actingAs($this->responsable)->delete('/profil/photo')->assertRedirect('/profil');

        $this->assertNull($this->responsable->fresh()->photo);
        Storage::disk('local')->assertMissing("photos/{$this->responsable->id}.jpg");
    }
}