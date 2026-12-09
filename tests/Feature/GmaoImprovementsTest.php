<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Affectation;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Maintenance;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GmaoImprovementsTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::create([
            'nom' => 'Admin',
            'prenom' => 'Système',
            'email' => 'admin@example.com',
            'password' => 'a-secure-password',
            'role' => 'admin',
        ]);
    }

    private function makeTechnician(): User
    {
        return User::create([
            'nom' => 'Tech',
            'prenom' => 'Jean',
            'email' => 'tech@example.com',
            'password' => 'a-secure-password',
            'role' => 'technicien',
        ]);
    }

    private function makeEquipment(string $code, array $overrides = []): Equipment
    {
        return Equipment::create(array_merge([
            'code_unique' => $code,
            'designation' => "Appareil {$code}",
            'quantite' => 1,
            'etat' => 'en stock',
        ], $overrides));
    }

    private function makeMaintenance(Equipment $equipment, string $datePrevue, string $statut = 'planifiée'): Maintenance
    {
        return Maintenance::create([
            'type_maintenance' => 'Préventive',
            'date_prevue' => $datePrevue,
            'statut' => $statut,
            'equipement_id' => $equipment->id,
        ]);
    }

    // ---- 1. Maintenances en retard ----

    public function test_overdue_scope_keeps_only_planned_maintenances_past_their_date(): void
    {
        $equipment = $this->makeEquipment('EQ-1');
        $late = $this->makeMaintenance($equipment, now()->subDays(3)->toDateString());
        $this->makeMaintenance($equipment, now()->toDateString());
        $this->makeMaintenance($equipment, now()->addDays(3)->toDateString());
        $this->makeMaintenance($equipment, now()->subDays(3)->toDateString(), 'en cours');
        $this->makeMaintenance($equipment, now()->subDays(3)->toDateString(), 'terminée');

        $this->assertSame([$late->id], Maintenance::overdue()->pluck('id')->all());
        $this->assertTrue($late->fresh()->isOverdue());
    }

    public function test_dashboard_shows_the_overdue_maintenance_count(): void
    {
        $equipment = $this->makeEquipment('EQ-1');
        $this->makeMaintenance($equipment, now()->subDays(2)->toDateString());
        $this->makeMaintenance($equipment, now()->subDays(5)->toDateString());
        $this->makeMaintenance($equipment, now()->addDays(5)->toDateString());

        $this->actingAs($this->makeAdmin())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('overdueMaintenances', 2)
            ->assertSee('En retard')
            ->assertSee(route('maintenances.index', ['retard' => 1]), false);
    }

    public function test_maintenance_list_flags_and_filters_overdue_interventions(): void
    {
        $this->makeMaintenance($this->makeEquipment('EQ-LATE'), now()->subDay()->toDateString());
        $this->makeMaintenance($this->makeEquipment('EQ-FUTURE'), now()->addDays(10)->toDateString());

        $this->actingAs($this->makeAdmin())
            ->get(route('maintenances.index'))
            ->assertOk()
            ->assertSee('En retard')
            ->assertSee('EQ-FUTURE');

        $this->get(route('maintenances.index', ['retard' => 1]))
            ->assertOk()
            ->assertSee('EQ-LATE')
            ->assertDontSee('EQ-FUTURE');
    }

    // ---- 4. Catégories et services ----

    public function test_administrator_can_create_update_and_delete_a_category(): void
    {
        $this->actingAs($this->makeAdmin());

        $this->get(route('categories.index'))->assertOk();
        $this->get(route('categories.create'))->assertOk();

        $this->post(route('categories.store'), ['nom_categorie' => 'Informatique', 'description' => 'PC'])
            ->assertRedirect(route('categories.index'));
        $category = Category::where('nom_categorie', 'Informatique')->firstOrFail();
        $this->assertTrue(ActivityLog::where('entity_type', 'categories')->where('type_action', 'CREATE')->exists());

        $this->get(route('categories.edit', $category))->assertOk()->assertSee('Informatique');
        $this->put(route('categories.update', $category), ['nom_categorie' => 'Informatique & réseau'])
            ->assertRedirect(route('categories.index'));
        $this->assertSame('Informatique & réseau', $category->fresh()->nom_categorie);

        $this->delete(route('categories.destroy', $category))->assertRedirect(route('categories.index'));
        $this->assertModelMissing($category);
    }

    public function test_category_name_must_be_unique(): void
    {
        Category::create(['nom_categorie' => 'Mobilier']);

        $this->actingAs($this->makeAdmin())
            ->post(route('categories.store'), ['nom_categorie' => 'Mobilier'])
            ->assertSessionHasErrors('nom_categorie');
    }

    public function test_category_used_by_equipment_cannot_be_deleted(): void
    {
        $category = Category::create(['nom_categorie' => 'Médical']);
        $this->makeEquipment('EQ-1', ['categorie_id' => $category->id]);

        $this->actingAs($this->makeAdmin())
            ->delete(route('categories.destroy', $category))
            ->assertSessionHasErrors('referential');
        $this->assertModelExists($category);
    }

    public function test_administrator_can_create_and_delete_an_unused_service(): void
    {
        $this->actingAs($this->makeAdmin());

        $this->get(route('services.index'))->assertOk();
        $this->post(route('services.store'), ['nom_service' => 'Radiologie'])
            ->assertRedirect(route('services.index'));
        $service = Service::where('nom_service', 'Radiologie')->firstOrFail();

        $this->delete(route('services.destroy', $service))->assertRedirect(route('services.index'));
        $this->assertModelMissing($service);
    }

    public function test_service_with_affectations_cannot_be_deleted(): void
    {
        $service = Service::create(['nom_service' => 'Urgences']);
        Affectation::create([
            'type_mouvement' => 'affectation',
            'quantite' => 1,
            'date_affectation' => now()->toDateString(),
            'equipement_id' => $this->makeEquipment('EQ-1')->id,
            'service_id' => $service->id,
        ]);

        $this->actingAs($this->makeAdmin())
            ->delete(route('services.destroy', $service))
            ->assertSessionHasErrors('referential');
        $this->assertModelExists($service);
    }

    public function test_technician_cannot_manage_categories_or_services(): void
    {
        $this->actingAs($this->makeTechnician());

        $this->get(route('categories.index'))->assertForbidden();
        $this->post(route('categories.store'), ['nom_categorie' => 'X'])->assertForbidden();
        $this->get(route('services.index'))->assertForbidden();
        $this->post(route('services.store'), ['nom_service' => 'X'])->assertForbidden();
    }

    // ---- 7. Suppressions réservées à l'administrateur ----

    public function test_technician_cannot_delete_business_records(): void
    {
        $equipment = $this->makeEquipment('EQ-1');
        $maintenance = $this->makeMaintenance($this->makeEquipment('EQ-2'), now()->addDay()->toDateString());
        $affectation = Affectation::create([
            'type_mouvement' => 'affectation',
            'quantite' => 1,
            'date_affectation' => now()->toDateString(),
            'equipement_id' => $this->makeEquipment('EQ-3')->id,
            'service_id' => Service::create(['nom_service' => 'Urgences'])->id,
        ]);

        $this->actingAs($this->makeTechnician());

        $this->delete(route('equipements.destroy', $equipment))->assertForbidden();
        $this->delete(route('maintenances.destroy', $maintenance))->assertForbidden();
        $this->delete(route('affectations.destroy', $affectation))->assertForbidden();

        $this->assertModelExists($equipment);
        $this->assertModelExists($maintenance);
        $this->assertModelExists($affectation);
    }

    public function test_technician_does_not_see_delete_buttons(): void
    {
        $this->makeMaintenance($this->makeEquipment('EQ-1'), now()->addDay()->toDateString());

        $this->actingAs($this->makeTechnician());

        $this->get(route('equipements.index'))->assertOk()->assertSee('EQ-1')->assertDontSee('>Supprimer<', false);
        $this->get(route('maintenances.index'))->assertOk()->assertSee('EQ-1')->assertDontSee('>Supprimer<', false);
    }

    public function test_administrator_can_still_delete_a_maintenance(): void
    {
        $maintenance = $this->makeMaintenance($this->makeEquipment('EQ-1'), now()->addDay()->toDateString());

        $this->actingAs($this->makeAdmin())
            ->delete(route('maintenances.destroy', $maintenance))
            ->assertRedirect(route('maintenances.index'));

        $this->assertModelMissing($maintenance);
    }

    // ---- 9. Index base de données ----

    public function test_maintenances_table_has_a_status_and_planned_date_index(): void
    {
        $this->assertTrue(Schema::hasIndex('maintenances', ['statut', 'date_prevue']));
    }
}
