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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GmaoWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(array $overrides = []): User
    {
        return User::create(array_merge([
            'nom' => 'Admin',
            'prenom' => 'Système',
            'email' => 'admin@example.com',
            'password' => 'a-secure-password',
            'role' => 'admin',
        ], $overrides));
    }

    private function makeTechnician(array $overrides = []): User
    {
        return User::create(array_merge([
            'nom' => 'Tech',
            'prenom' => 'Jean',
            'email' => 'tech@example.com',
            'password' => 'a-secure-password',
            'role' => 'technicien',
        ], $overrides));
    }

    public function test_guest_is_redirected_to_login_from_the_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_authenticated_pages_render_for_an_administrator(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Voici l’état de votre parc.');

        foreach ([
            'equipements.index',
            'equipements.create',
            'affectations.index',
            'affectations.create',
            'maintenances.index',
            'maintenances.create',
            'reports.index',
            'profile.edit',
            'utilisateurs.index',
            'utilisateurs.create',
            'logs.index',
        ] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('id="menu-toggle"', false)
                ->assertSee('class="min-w-0 overflow-x-clip lg:ml-72"', false);
        }
    }

    public function test_dashboard_lists_recent_equipment(): void
    {
        $admin = $this->makeAdmin();
        Equipment::create([
            'code_unique' => 'EQ-006',
            'designation' => 'Équipement récent',
            'quantite' => 1,
            'seuil_alerte' => 1,
            'etat' => 'en stock',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Équipement récent');
    }

    public function test_dashboard_shows_a_seven_day_activity_chart(): void
    {
        $admin = $this->makeAdmin();
        ActivityLog::create([
            'action' => 'Connexion',
            'type_action' => 'Info',
            'date_action' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $chart = $response->viewData('activityChart');
        $this->assertCount(7, $chart);
        $this->assertSame(1, $chart[6]['count']);
    }

    public function test_user_can_sign_in_with_email_and_password(): void
    {
        $this->makeTechnician([
            'email' => 'technicien@example.com',
        ]);

        $this->post(route('login.store'), [
            'email' => 'technicien@example.com',
            'password' => 'a-secure-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('logs', ['action' => 'Connexion', 'entity_type' => 'users']);
    }

    public function test_failed_sign_in_keeps_user_unauthenticated(): void
    {
        $this->post(route('login.store'), [
            'email' => 'inconnu@example.com',
            'password' => 'invalid-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_technician_cannot_open_admin_routes(): void
    {
        $technician = $this->makeTechnician();

        $this->actingAs($technician)
            ->get(route('utilisateurs.index'))
            ->assertForbidden();

        $log = ActivityLog::create([
            'action' => 'Entrée protégée',
            'type_action' => 'Info',
            'date_action' => now(),
        ]);

        $this->delete(route('logs.destroy', $log))->assertForbidden();
        $this->assertDatabaseHas('logs', ['id' => $log->id]);
    }

    public function test_equipment_can_be_created_and_is_logged(): void
    {
        $user = $this->makeAdmin();
        $category = Category::create([
            'nom_categorie' => 'Informatique',
            'description' => 'Matériel informatique',
        ]);

        $this->actingAs($user)->post(route('equipements.store'), [
            'designation' => 'Moniteur',
            'categorie_id' => $category->id,
            'marque' => 'Philips',
            'modele' => 'MX450',
            'quantite' => 3,
            'seuil_alerte' => 1,
            'source_financement' => 'Budget annuel',
        ])->assertRedirect(route('equipements.index'));

        $equipments = Equipment::orderBy('id')->get();
        $this->assertCount(3, $equipments);
        $equipment = $equipments->firstOrFail();
        $this->assertSame('Moniteur', $equipment->designation);
        $this->assertSame($user->id, $equipment->user_id);
        $this->assertSame($category->id, $equipment->categorie_id);
        $this->assertSame(1, $equipment->quantite);
        $this->assertSame([1, 1, 1], $equipments->pluck('quantite')->all());
        $this->assertCount(3, $equipments->pluck('code_unique')->unique());
        $this->assertSame(1, $equipment->seuil_alerte);
        $this->assertSame('Budget annuel', $equipment->source_financement);
        $this->assertSame('en stock', $equipment->etat);
        $this->assertMatchesRegularExpression('/^EQ-\d{4}-[A-Z0-9]{10}$/', $equipment->code_unique);
        $this->assertDatabaseHas('logs', ['entity_type' => 'equipements', 'entity_id' => $equipment->id]);

        $this->get(route('equipements.index'))
            ->assertOk()
            ->assertSee('Unités identifiées')
            ->assertSee('Source de financement')
            ->assertSee('Budget annuel')
            ->assertSee('En stock');
    }

    public function test_equipment_form_uses_a_category_dropdown_and_hides_the_code_input(): void
    {
        $user = $this->makeAdmin();
        Category::create(['nom_categorie' => 'Informatique']);

        $this->actingAs($user)
            ->get(route('equipements.create'))
            ->assertOk()
            ->assertSee('name="categorie_id"', false)
            ->assertSee('<select', false)
            ->assertSee('Informatique')
            ->assertSee('Généré automatiquement à la création')
            ->assertSee('Chaque appareil aura sa propre fiche')
            ->assertSee('État initial')
            ->assertSee('En stock')
            ->assertDontSee('name="code_unique"', false);
    }

    public function test_activity_history_is_paginated_five_entries_per_page(): void
    {
        $admin = $this->makeAdmin();

        foreach (range(1, 6) as $entry) {
            ActivityLog::create([
                'user_id' => $admin->id,
                'action' => 'Connexion',
                'type_action' => 'Info',
                'date_action' => now()->subMinutes($entry),
            ]);
        }

        $this->actingAs($admin);

        $firstPage = $this->get(route('logs.index'))->assertOk();
        $this->assertCount(5, $firstPage->viewData('logs'));
        $this->assertSame(6, $firstPage->viewData('logs')->total());
        $firstPage->assertSee('Voir');
        $firstPage->assertSee('aria-label="Pagination de l’historique"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('>2</a>', false);

        $secondPage = $this->get(route('logs.index', ['page' => 2]))->assertOk();
        $this->assertCount(1, $secondPage->viewData('logs'));
    }

    public function test_administrator_can_delete_an_activity_history_entry(): void
    {
        $admin = $this->makeAdmin();
        $log = ActivityLog::create([
            'action' => 'Entrée à supprimer',
            'type_action' => 'Info',
            'date_action' => now(),
        ]);

        $this->actingAs($admin)
            ->delete(route('logs.destroy', $log))
            ->assertRedirect(route('logs.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('logs', ['id' => $log->id]);
    }

    public function test_affectation_updates_equipment_status(): void
    {
        $user = $this->makeTechnician();
        $service = Service::create(['nom_service' => 'CARDIOLOGIE']);
        $equipments = collect(range(2, 6))->map(fn (int $number): Equipment => Equipment::create([
            'code_unique' => 'EQ-00'.$number,
            'designation' => 'Pompe',
            'quantite' => 1,
            'seuil_alerte' => 1,
            'etat' => 'en stock',
        ]));

        $this->actingAs($user)->post(route('affectations.store'), [
            'equipement_ids' => $equipments->take(2)->pluck('id')->all(),
            'service_id' => $service->id,
            'quantite' => '2',
            'date_affectation' => '2026-10-23',
        ])->assertRedirect(route('affectations.index'));

        $this->assertSame(2, Equipment::where('etat', 'distribué')->count());
        $this->assertSame(3, Equipment::where('etat', 'en stock')->count());
        $this->assertSame(2, Affectation::where('service_id', $service->id)->where('type_mouvement', 'affectation')->count());
        $this->assertSame(
            $equipments->take(2)->pluck('code_unique')->sort()->values()->all(),
            Affectation::with('equipment')->orderBy('equipement_id')->get()->pluck('equipment.code_unique')->sort()->values()->all(),
        );
    }

    public function test_returning_an_affectation_restores_equipment_to_stock(): void
    {
        $user = $this->makeTechnician();
        $service = Service::create(['nom_service' => 'MÉDECINE']);
        $equipment = Equipment::create([
            'code_unique' => 'EQ-004',
            'designation' => 'Respirateur',
            'quantite' => 1,
            'seuil_alerte' => 1,
            'etat' => 'en stock',
        ]);
        $affectation = Affectation::create([
            'equipement_id' => $equipment->id,
            'service_id' => $service->id,
            'type_mouvement' => 'affectation',
            'quantite' => 1,
            'date_affectation' => '2026-10-20',
            'user_id' => $user->id,
        ]);
        $equipment->update(['etat' => 'distribué']);

        $this->actingAs($user)->put(route('affectations.update', $affectation), [
            'service_id' => $service->id,
            'quantite' => '1',
            'type_mouvement' => 'retour',
        ])->assertRedirect(route('affectations.index'));

        $this->assertDatabaseHas('equipements', ['id' => $equipment->id, 'etat' => 'en stock']);
    }

    public function test_completing_a_maintenance_restores_equipment_to_stock(): void
    {
        $user = $this->makeTechnician();
        $equipment = Equipment::create([
            'code_unique' => 'EQ-005',
            'designation' => 'Analyseur',
            'quantite' => 1,
            'seuil_alerte' => 1,
            'etat' => 'en stock',
        ]);

        $this->actingAs($user)->post(route('maintenances.store'), [
            'equipement_id' => $equipment->id,
            'type_maintenance' => 'Préventive',
            'date_prevue' => '2026-10-23',
            'statut' => 'planifiée',
            'technicien_id' => $user->id,
        ])->assertRedirect(route('maintenances.index'));

        $maintenance = Maintenance::firstOrFail();
        $this->assertDatabaseHas('equipements', ['id' => $equipment->id, 'etat' => 'en maintenance']);
        $this->assertSame($user->id, $maintenance->technicien_id);

        $this->put(route('maintenances.update', $maintenance), [
            'type_maintenance' => 'Préventive',
            'statut' => 'terminée',
            'date_execution' => '2026-10-23',
            'technicien_id' => $user->id,
        ])->assertRedirect(route('maintenances.index'));

        $this->assertDatabaseHas('equipements', ['id' => $equipment->id, 'etat' => 'en stock']);
    }

    public function test_maintenance_form_loads_the_assigned_service_for_an_affected_equipment(): void
    {
        $user = $this->makeTechnician();
        $service = Service::create(['nom_service' => 'CARDIOLOGIE']);
        $equipment = Equipment::create([
            'code_unique' => 'EQ-007',
            'designation' => 'Moniteur',
            'quantite' => 1,
            'seuil_alerte' => 1,
            'etat' => 'distribué',
        ]);
        Affectation::create([
            'equipement_id' => $equipment->id,
            'service_id' => $service->id,
            'type_mouvement' => 'affectation',
            'quantite' => 1,
            'date_affectation' => '2026-10-20',
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('maintenances.create'))
            ->assertOk()
            ->assertSee('data-service="CARDIOLOGIE"', false)
            ->assertSee('En cours');

        $this->post(route('maintenances.store'), [
            'equipement_id' => $equipment->id,
            'type_maintenance' => 'Corrective',
            'date_prevue' => '2026-10-24',
            'statut' => 'planifiée',
        ])->assertRedirect(route('maintenances.index'));

        $this->assertDatabaseHas('equipements', [
            'id' => $equipment->id,
            'etat' => 'en maintenance',
        ]);
    }

    public function test_login_history_shows_actions_only_until_the_next_session(): void
    {
        $user = $this->makeAdmin([
            'email' => 'history@example.com',
        ]);
        $firstLogin = ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'Connexion',
            'type_action' => 'INFO',
            'date_action' => now()->subMinutes(5),
        ]);
        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'Ajout de l’équipement Moniteur',
            'type_action' => 'CREATE',
            'date_action' => now()->subMinutes(4),
        ]);
        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'Déconnexion',
            'type_action' => 'INFO',
            'date_action' => now()->subMinutes(3),
        ]);
        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'Connexion',
            'type_action' => 'INFO',
            'date_action' => now()->subMinutes(2),
        ]);
        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'Suppression d’un équipement',
            'type_action' => 'DELETE',
            'date_action' => now()->subMinute(),
        ]);

        $response = $this->actingAs($user)
            ->get(route('logs.index'))
            ->assertOk()
            ->assertSee('Ajout de l’équipement Moniteur')
            ->assertSee('Suppression d’un équipement')
            ->assertSee('id="details-'.$firstLogin->id.'"', false);

        $this->assertSame(
            ['Connexion', 'Ajout de l’équipement Moniteur', 'Déconnexion'],
            $response->viewData('detailsByLogin')[$firstLogin->id]->pluck('action')->all(),
        );
    }

    public function test_non_stock_equipment_cannot_be_affected_twice(): void
    {
        $user = $this->makeTechnician();
        $service = Service::create(['nom_service' => 'PÉDIATRIE']);
        $equipment = Equipment::create([
            'code_unique' => 'EQ-003',
            'designation' => 'Échographe',
            'quantite' => 1,
            'seuil_alerte' => 1,
            'etat' => 'distribué',
        ]);

        $this->actingAs($user)->post(route('affectations.store'), [
            'equipement_id' => $equipment->id,
            'service_id' => $service->id,
            'quantite' => 1,
            'date_affectation' => '2026-10-23',
        ])->assertSessionHasErrors('equipement_ids');

        $this->assertSame(0, Affectation::count());
        $this->assertSame(0, ActivityLog::where('entity_type', 'affectations')->count());
    }

    public function test_affectation_quantity_cannot_exceed_the_available_selected_units(): void
    {
        $user = $this->makeTechnician();
        $service = Service::create(['nom_service' => 'CARDIOLOGIE']);
        $availableEquipment = collect(range(1, 2))->map(fn (int $number): Equipment => Equipment::create([
            'code_unique' => 'QTY-00'.$number,
            'designation' => 'Tensiomètre',
            'quantite' => 1,
            'seuil_alerte' => 1,
            'etat' => 'en stock',
        ]));
        $alreadyAssigned = Equipment::create([
            'code_unique' => 'QTY-003',
            'designation' => 'Tensiomètre',
            'quantite' => 1,
            'seuil_alerte' => 1,
            'etat' => 'distribué',
        ]);

        $this->actingAs($user)->post(route('affectations.store'), [
            'equipement_ids' => [$availableEquipment->first()->id],
            'service_id' => $service->id,
            'quantite' => 3,
            'date_affectation' => '2026-11-04',
        ])->assertSessionHasErrors('quantite');

        $this->assertSame(0, Affectation::count());
        $this->assertSame('en stock', $availableEquipment->first()->fresh()->etat);
        $this->assertSame('distribué', $alreadyAssigned->fresh()->etat);
    }

    public function test_zero_quantity_shows_the_missing_equipment_error_instead_of_a_quantity_error(): void
    {
        $user = $this->makeTechnician();
        $service = Service::create(['nom_service' => 'CARDIOLOGIE']);

        $this->actingAs($user)->post(route('affectations.store'), [
            'service_id' => $service->id,
            'quantite' => 0,
            'date_affectation' => '2026-11-04',
        ])->assertSessionHasErrors(['equipement_ids'])
            ->assertSessionDoesntHaveErrors(['quantite']);

        $this->assertSame(0, Affectation::count());
    }

    public function test_equipment_details_are_linked_from_inventory_affectations_and_maintenances(): void
    {
        $user = $this->makeTechnician();
        $service = Service::create(['nom_service' => 'CARDIOLOGIE']);
        $equipment = Equipment::create([
            'code_unique' => 'DETAIL-001',
            'designation' => 'Tensiomètre détaillé',
            'quantite' => 1,
            'seuil_alerte' => 1,
            'etat' => 'en stock',
            'marque' => 'Omron',
            'modele' => 'M3',
            'numero_serie' => 'SERIE-001',
        ]);
        $affectation = Affectation::create([
            'equipement_id' => $equipment->id,
            'service_id' => $service->id,
            'type_mouvement' => 'affectation',
            'quantite' => 1,
            'date_affectation' => '2026-11-04',
            'user_id' => $user->id,
        ]);
        $maintenance = Maintenance::create([
            'equipement_id' => $equipment->id,
            'type_maintenance' => 'Préventive',
            'date_prevue' => '2026-11-05',
            'statut' => 'planifiée',
            'user_id' => $user->id,
            'technicien_id' => $user->id,
        ]);

        $this->actingAs($user);
        $detailsUrl = route('equipements.show', $equipment);

        $this->get(route('equipements.index'))
            ->assertOk()
            ->assertSee($detailsUrl)
            ->assertSee('Détails');

        $this->get(route('affectations.index'))
            ->assertOk()
            ->assertSee($detailsUrl)
            ->assertSee('Détails matériel');

        $this->get(route('affectations.create'))
            ->assertOk()
            ->assertSee($detailsUrl)
            ->assertSee('Voir les détails de Tensiomètre détaillé DETAIL-001');

        $this->get(route('maintenances.index'))
            ->assertOk()
            ->assertSee($detailsUrl)
            ->assertSee('Détails matériel');

        $this->get(route('maintenances.create'))
            ->assertOk()
            ->assertSee($detailsUrl)
            ->assertSee('Voir les détails du matériel sélectionné');

        $this->get($detailsUrl)
            ->assertOk()
            ->assertSee('Fiche matériel')
            ->assertSee('SERIE-001')
            ->assertSee($affectation->service->nom_service)
            ->assertSee($maintenance->type_maintenance);
    }

    public function test_profile_photo_can_be_uploaded_and_is_shown_in_the_profile_and_navigation(): void
    {
        $user = $this->makeTechnician();

        $this->actingAs($user)
            ->post(route('profile.update'), [
                '_method' => 'PUT',
                'nom' => $user->nom,
                'prenom' => $user->prenom,
                'email' => $user->email,
                'photo' => UploadedFile::fake()->image('profil.png'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertNotEmpty($user->photo);
        $this->assertStringStartsWith('data:image/png;base64,', $user->profilePhotoDataUri());

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Photo actuelle')
            ->assertSee('id="profile-photo-input"', false)
            ->assertSee('data:image/png;base64,', false);
    }

    public function test_profile_photo_compatibility_migration_adds_the_column_to_existing_users(): void
    {
        $user = $this->makeTechnician();
        Schema::table('users', function ($table): void {
            $table->dropColumn('photo');
        });

        $migration = require database_path('migrations/2026_11_04_000002_add_profile_photo_to_existing_users.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumn('users', 'photo'));
        $this->assertSame($user->email, $user->fresh()->email);
        $this->assertNull($user->fresh()->photo);
    }

    public function test_dashboard_calculates_group_stock_after_affecting_only_selected_units(): void
    {
        $user = $this->makeTechnician();
        $service = Service::create(['nom_service' => 'CARDIOLOGIE']);
        $equipments = collect(range(1, 5))->map(fn (int $number): Equipment => Equipment::create([
            'code_unique' => 'BP-00'.$number,
            'designation' => 'Tensiomètre',
            'quantite' => 1,
            'seuil_alerte' => 3,
            'etat' => 'en stock',
        ]));

        $this->actingAs($user)->post(route('affectations.store'), [
            'equipement_ids' => $equipments->take(2)->pluck('id')->all(),
            'service_id' => $service->id,
            'date_affectation' => '2026-11-04',
        ])->assertRedirect(route('affectations.index'));

        $response = $this->get(route('dashboard'))->assertOk()->assertSee('Alertes de stock');
        $this->assertCount(1, $response->viewData('lowStockItems'));
        $stockAlert = $response->viewData('lowStockItems')->first();
        $this->assertSame(3, (int) $stockAlert->available_units);
        $this->assertSame(5, (int) $stockAlert->total_units);
        $response->assertSee('Tensiomètre');
        $this->assertSame(5, $response->viewData('equipmentCount'));
        $this->assertSame(3, $response->viewData('availableStockCount'));
        $this->assertSame(3, (int) $response->viewData('equipmentByStatus')->get('en stock'));
        $this->assertSame(2, $response->viewData('activeAffectations'));
        $this->assertSame(1, $response->viewData('lowStockCount'));
    }

    public function test_legacy_multi_unit_equipment_is_split_without_reassigning_existing_history(): void
    {
        Equipment::create([
            'code_unique' => 'LEGACY-SAFE',
            'designation' => 'Tensiomètre sans historique',
            'quantite' => 3,
            'seuil_alerte' => 1,
            'etat' => 'en stock',
        ]);
        $historicEquipment = Equipment::create([
            'code_unique' => 'LEGACY-HISTORY',
            'designation' => 'Tensiomètre avec historique',
            'quantite' => 2,
            'seuil_alerte' => 1,
            'etat' => 'distribué',
        ]);
        $service = Service::create(['nom_service' => 'CARDIOLOGIE']);
        Affectation::create([
            'equipement_id' => $historicEquipment->id,
            'service_id' => $service->id,
            'type_mouvement' => 'affectation',
            'quantite' => 1,
            'date_affectation' => '2026-11-04',
        ]);

        $migration = require database_path('migrations/2026_11_04_000001_split_legacy_equipment_stock_into_units.php');
        $migration->up();

        $splitUnits = Equipment::where('designation', 'Tensiomètre sans historique')->get();
        $this->assertCount(3, $splitUnits);
        $this->assertSame([1, 1, 1], $splitUnits->pluck('quantite')->all());
        $this->assertCount(3, $splitUnits->pluck('code_unique')->unique());
        $this->assertSame(2, $historicEquipment->fresh()->quantite);
        $this->assertSame(1, Equipment::where('code_unique', 'LEGACY-HISTORY')->count());
    }

    public function test_dashboard_subtracts_only_the_assigned_quantity_from_a_legacy_stock_group(): void
    {
        $equipment = Equipment::create([
            'code_unique' => 'LEGACY-BP',
            'designation' => 'Tensiomètre historique',
            'quantite' => 5,
            'seuil_alerte' => 3,
            'etat' => 'distribué',
        ]);
        $service = Service::create(['nom_service' => 'CARDIOLOGIE']);
        Affectation::create([
            'equipement_id' => $equipment->id,
            'service_id' => $service->id,
            'type_mouvement' => 'affectation',
            'quantite' => 2,
            'date_affectation' => '2026-11-04',
        ]);

        $response = $this->actingAs($this->makeAdmin())->get(route('dashboard'))->assertOk();

        $this->assertSame(5, $response->viewData('equipmentCount'));
        $this->assertSame(3, $response->viewData('availableStockCount'));
        $this->assertSame(1, $response->viewData('lowStockCount'));
        $this->assertSame(3, (int) $response->viewData('lowStockItems')->first()->available_units);
    }

    public function test_reports_module_lists_four_reports_and_inventory_can_be_exported_as_csv(): void
    {
        $user = $this->makeAdmin();
        $category = Category::create(['nom_categorie' => 'Biomédical']);
        Equipment::create([
            'code_unique' => 'REPORT-001',
            'designation' => 'Tensiomètre',
            'marque' => 'Omron',
            'modele' => 'M3',
            'quantite' => 1,
            'seuil_alerte' => 1,
            'etat' => 'en stock',
            'categorie_id' => $category->id,
        ]);

        $this->actingAs($user)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Inventaire')
            ->assertSee('Affectations')
            ->assertSee('Matériels en alerte')
            ->assertSee('Maintenances');

        $this->get(route('reports.show', 'inventaire'))
            ->assertOk()
            ->assertSee('Tensiomètre')
            ->assertSee('REPORT-001')
            ->assertSee('Omron')
            ->assertSee('Imprimer / PDF')
            ->assertSee('Exporter CSV');

        $csvResponse = $this->get(route('reports.csv', 'inventaire'))->assertOk();
        $this->assertStringContainsString('text/csv', $csvResponse->headers->get('content-type'));
        $this->assertStringContainsString('REPORT-001', $csvResponse->streamedContent());
    }

    public function test_reports_landing_page_renders_distinct_colored_cards_and_readable_information_panel(): void
    {
        $response = $this->actingAs($this->makeAdmin())->get(route('reports.index'));

        $response->assertOk()
            ->assertSee('bg-gradient-to-br from-blue-50 via-white to-blue-50/70', false)
            ->assertSee('bg-gradient-to-br from-emerald-50 via-white to-emerald-50/70', false)
            ->assertSee('bg-gradient-to-br from-violet-50 via-white to-violet-50/70', false)
            ->assertSee('bg-gradient-to-br from-teal-50 via-white to-teal-50/70', false)
            ->assertSee('bg-blue-50 p-4 text-sm text-blue-950', false)
            ->assertSee('bg-blue-800 text-sm font-bold text-white', false);
    }

    public function test_affectation_and_maintenance_reports_respect_the_selected_period(): void
    {
        $user = $this->makeTechnician();
        $service = Service::create(['nom_service' => 'CARDIOLOGIE']);
        $equipment = Equipment::create([
            'code_unique' => 'REPORT-PERIOD',
            'designation' => 'Moniteur',
            'quantite' => 1,
            'seuil_alerte' => 0,
            'etat' => 'en stock',
        ]);
        foreach (['2026-10-10', '2026-11-10'] as $date) {
            Affectation::create([
                'equipement_id' => $equipment->id,
                'service_id' => $service->id,
                'type_mouvement' => 'retour',
                'quantite' => 1,
                'date_affectation' => $date,
                'user_id' => $user->id,
            ]);
            Maintenance::create([
                'equipement_id' => $equipment->id,
                'type_maintenance' => 'Inspection '.$date,
                'date_prevue' => $date,
                'statut' => 'terminée',
                'user_id' => $user->id,
            ]);
        }

        $this->actingAs($user);
        $affectations = $this->get(route('reports.show', [
            'report' => 'affectations',
            'from' => '2026-11-01',
            'to' => '2026-11-30',
        ]))->assertOk()->viewData('rows');
        $this->assertCount(1, $affectations);
        $this->assertSame('10/11/2026', $affectations[0][0]);

        $maintenances = $this->get(route('reports.show', [
            'report' => 'maintenances',
            'from' => '2026-11-01',
            'to' => '2026-11-30',
        ]))->assertOk()->viewData('rows');
        $this->assertCount(1, $maintenances);
        $this->assertSame('Inspection 2026-11-10', $maintenances[0][4]);
    }

    public function test_alert_report_uses_available_quantity_and_threshold(): void
    {
        $admin = $this->makeAdmin();
        $service = Service::create(['nom_service' => 'CARDIOLOGIE']);
        $equipment = Equipment::create([
            'code_unique' => 'REPORT-ALERT',
            'designation' => 'Tensiomètre en lot',
            'quantite' => 5,
            'seuil_alerte' => 3,
            'etat' => 'distribué',
        ]);
        Affectation::create([
            'equipement_id' => $equipment->id,
            'service_id' => $service->id,
            'type_mouvement' => 'affectation',
            'quantite' => 2,
            'date_affectation' => '2026-11-05',
        ]);

        $rows = $this->actingAs($admin)->get(route('reports.show', 'alertes'))->assertOk()->viewData('rows');

        $this->assertCount(1, $rows);
        $this->assertSame(['Sans catégorie', 'Tensiomètre en lot', '', '', 5, 3, 3], $rows[0]);
    }
}
