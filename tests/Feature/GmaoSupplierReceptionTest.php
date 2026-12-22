<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Fournisseur;
use App\Models\Reception;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GmaoSupplierReceptionTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'admin', string $email = 'admin@example.com'): User
    {
        return User::create([
            'nom' => 'Nom',
            'prenom' => ucfirst($role),
            'email' => $email,
            'password' => 'a-secure-password',
            'role' => $role,
        ]);
    }

    private function makeFournisseur(array $overrides = []): Fournisseur
    {
        return Fournisseur::create(array_merge([
            'nom_fournisseur' => 'BioMed Afrique',
            'type_fournisseur' => 'fournisseur',
        ], $overrides));
    }

    private function receptionPayload(Fournisseur $fournisseur, array $overrides = []): array
    {
        return array_merge([
            'fournisseur_id' => $fournisseur->id,
            'numero_bon_livraison' => 'BL-2026-0042',
            'date_reception' => '2026-12-15',
            'designation' => 'Moniteur multiparamétrique',
            'marque' => 'Mindray',
            'modele' => 'uMEC 10',
            'quantite_recue' => 3,
            'seuil_alerte' => 1,
            'numeros_serie' => "SN-A\nSN-B\nSN-C",
        ], $overrides);
    }

    // ---- Fournisseurs ----

    public function test_supplier_pages_render(): void
    {
        $fournisseur = $this->makeFournisseur();
        $this->actingAs($this->makeUser('technicien', 'tech@example.com'));

        $this->get(route('fournisseurs.index'))->assertOk()->assertSee('BioMed Afrique');
        $this->get(route('fournisseurs.create'))->assertOk()->assertSee('name="type_fournisseur"', false);
        $this->get(route('fournisseurs.edit', $fournisseur))->assertOk()->assertSee('BioMed Afrique');
    }

    public function test_a_supplier_can_be_created_and_updated(): void
    {
        $this->actingAs($this->makeUser('technicien', 'tech@example.com'));

        $this->post(route('fournisseurs.store'), [
            'nom_fournisseur' => 'Fondation Santé Plus',
            'type_fournisseur' => 'donateur',
            'telephone' => '0102030405',
            'email' => 'contact@sante-plus.org',
            'adresse' => 'Abidjan, Plateau',
        ])->assertRedirect(route('fournisseurs.index'));

        $fournisseur = Fournisseur::where('nom_fournisseur', 'Fondation Santé Plus')->sole();
        $this->assertSame('donateur', $fournisseur->type_fournisseur);
        $this->assertTrue(ActivityLog::where('entity_type', 'fournisseurs')->where('type_action', 'CREATE')->exists());

        $this->put(route('fournisseurs.update', $fournisseur), [
            'nom_fournisseur' => 'Fondation Santé Plus',
            'type_fournisseur' => 'partenaire',
        ])->assertRedirect(route('fournisseurs.index'));
        $this->assertSame('partenaire', $fournisseur->fresh()->type_fournisseur);
    }

    public function test_supplier_validation(): void
    {
        $this->makeFournisseur();
        $this->actingAs($this->makeUser());

        $this->post(route('fournisseurs.store'), [
            'nom_fournisseur' => 'BioMed Afrique',
            'type_fournisseur' => 'grossiste',
            'email' => 'pas-un-email',
        ])->assertSessionHasErrors(['nom_fournisseur', 'type_fournisseur', 'email']);
    }

    public function test_only_an_administrator_can_delete_an_unused_supplier(): void
    {
        $fournisseur = $this->makeFournisseur();

        $this->actingAs($this->makeUser('technicien', 'tech@example.com'))
            ->delete(route('fournisseurs.destroy', $fournisseur))
            ->assertForbidden();

        $this->actingAs($this->makeUser())
            ->delete(route('fournisseurs.destroy', $fournisseur))
            ->assertRedirect(route('fournisseurs.index'));
        $this->assertModelMissing($fournisseur);
    }

    public function test_a_supplier_with_receptions_cannot_be_deleted(): void
    {
        $admin = $this->makeUser();
        $fournisseur = $this->makeFournisseur();
        $this->actingAs($admin)->post(route('receptions.store'), $this->receptionPayload($fournisseur));

        $this->delete(route('fournisseurs.destroy', $fournisseur))->assertSessionHasErrors('fournisseur');
        $this->assertModelExists($fournisseur);
    }

    // ---- Réceptions ----

    public function test_reception_pages_render(): void
    {
        $this->makeFournisseur();
        $this->actingAs($this->makeUser('technicien', 'tech@example.com'));

        $this->get(route('receptions.index'))->assertOk();
        $this->get(route('receptions.create'))->assertOk()
            ->assertSee('name="numero_bon_livraison"', false)
            ->assertSee('BioMed Afrique');
    }

    public function test_a_reception_creates_one_equipment_per_received_unit(): void
    {
        $technician = $this->makeUser('technicien', 'tech@example.com');
        $fournisseur = $this->makeFournisseur();
        $category = Category::create(['nom_categorie' => 'Monitorage']);

        $response = $this->actingAs($technician)->post(
            route('receptions.store'),
            $this->receptionPayload($fournisseur, ['categorie_id' => $category->id]),
        );

        $reception = Reception::sole();
        $response->assertRedirect(route('receptions.show', $reception));
        $this->assertSame('BL-2026-0042', $reception->numero_bon_livraison);
        $this->assertSame(3, $reception->quantite_recue);
        $this->assertSame($fournisseur->id, $reception->fournisseur_id);
        $this->assertSame($technician->id, $reception->user_id);

        $units = Equipment::where('reception_id', $reception->id)->orderBy('numero_serie')->get();
        $this->assertCount(3, $units);
        $this->assertSame(['SN-A', 'SN-B', 'SN-C'], $units->pluck('numero_serie')->all());
        $this->assertCount(3, $units->pluck('code_unique')->unique());
        foreach ($units as $unit) {
            $this->assertSame('Moniteur multiparamétrique', $unit->designation);
            $this->assertSame(1, $unit->quantite);
            $this->assertSame('en stock', $unit->etat);
            $this->assertSame($category->id, $unit->categorie_id);
            $this->assertSame('2026-12-15', $unit->date_acquisition->toDateString());
            $this->assertSame('BioMed Afrique', $unit->source_financement);
        }
        $this->assertTrue(ActivityLog::where('entity_type', 'receptions')->where('entity_id', $reception->id)->exists());
    }

    public function test_serial_numbers_must_match_the_received_quantity(): void
    {
        $fournisseur = $this->makeFournisseur();

        $this->actingAs($this->makeUser())
            ->post(route('receptions.store'), $this->receptionPayload($fournisseur, ['numeros_serie' => "SN-A\nSN-B"]))
            ->assertSessionHasErrors('numeros_serie');

        $this->assertSame(0, Reception::count());
        $this->assertSame(0, Equipment::count());
    }

    public function test_reception_date_cannot_be_in_the_future_and_quantity_must_be_positive(): void
    {
        $fournisseur = $this->makeFournisseur();

        $this->actingAs($this->makeUser())
            ->post(route('receptions.store'), $this->receptionPayload($fournisseur, [
                'date_reception' => now()->addDay()->toDateString(),
                'quantite_recue' => 0,
                'numeros_serie' => '',
            ]))
            ->assertSessionHasErrors(['date_reception', 'quantite_recue']);
    }

    public function test_reception_detail_lists_the_created_units(): void
    {
        $fournisseur = $this->makeFournisseur();
        $this->actingAs($this->makeUser())->post(route('receptions.store'), $this->receptionPayload($fournisseur));
        $reception = Reception::sole();

        $this->get(route('receptions.show', $reception))
            ->assertOk()
            ->assertSee('BL-2026-0042')
            ->assertSee('BioMed Afrique')
            ->assertSee('SN-A')
            ->assertSee('SN-C');

        $this->get(route('receptions.index'))->assertOk()->assertSee('BL-2026-0042');
    }

    public function test_equipment_page_shows_its_supplier_and_delivery_note(): void
    {
        $fournisseur = $this->makeFournisseur();
        $this->actingAs($this->makeUser())->post(route('receptions.store'), $this->receptionPayload($fournisseur));

        $this->get(route('equipements.show', Equipment::first()))
            ->assertOk()
            ->assertSee('BioMed Afrique')
            ->assertSee('BL-2026-0042');
    }

    public function test_receptions_report_summarises_deliveries_per_supplier_for_the_period(): void
    {
        $this->actingAs($this->makeUser());
        $biomed = $this->makeFournisseur();
        $donor = $this->makeFournisseur(['nom_fournisseur' => 'Fondation Santé Plus', 'type_fournisseur' => 'donateur']);
        $this->makeFournisseur(['nom_fournisseur' => 'Sans Livraison']);

        $this->post(route('receptions.store'), $this->receptionPayload($biomed, ['date_reception' => '2026-11-05', 'numero_bon_livraison' => 'BL-1', 'numeros_serie' => '']));
        $this->post(route('receptions.store'), $this->receptionPayload($biomed, ['date_reception' => '2026-12-10', 'numero_bon_livraison' => 'BL-2', 'quantite_recue' => 2, 'numeros_serie' => '']));
        $this->post(route('receptions.store'), $this->receptionPayload($donor, ['date_reception' => '2026-12-12', 'numero_bon_livraison' => 'DON-1', 'quantite_recue' => 4, 'numeros_serie' => '']));

        $this->get(route('reports.index'))->assertOk()->assertSee('Réceptions par fournisseur');

        $this->get(route('reports.show', 'receptions'))
            ->assertOk()
            ->assertViewHas('rows', [
                ['BioMed Afrique', 'Fournisseur', 2, 5, '05/11/2026', '10/12/2026'],
                ['Fondation Santé Plus', 'Donateur', 1, 4, '12/12/2026', '12/12/2026'],
            ])
            ->assertDontSee('Sans Livraison');

        $this->get(route('reports.show', ['report' => 'receptions', 'from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertViewHas('rows', [
                ['BioMed Afrique', 'Fournisseur', 1, 2, '10/12/2026', '10/12/2026'],
                ['Fondation Santé Plus', 'Donateur', 1, 4, '12/12/2026', '12/12/2026'],
            ]);

        $csv = $this->get(route('reports.csv', 'receptions'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Fondation Santé Plus', $csv);
    }

    public function test_deleting_a_user_keeps_their_receptions(): void
    {
        $admin = $this->makeUser();
        $technician = $this->makeUser('technicien', 'tech@example.com');
        $this->actingAs($technician)->post(route('receptions.store'), $this->receptionPayload($this->makeFournisseur()));

        $this->actingAs($admin)->delete(route('utilisateurs.destroy', $technician));

        $this->assertModelMissing($technician);
        $this->assertNull(Reception::sole()->user_id);
    }
}
