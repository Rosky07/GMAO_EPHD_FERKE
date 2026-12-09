<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Equipment;
use App\Models\Maintenance;
use App\Models\User;
use App\Support\ReliabilityMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GmaoPreventiveReliabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 9)->setTime(0, 0));
    }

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

    private function makeEquipment(string $code = 'EQ-1', array $overrides = []): Equipment
    {
        return Equipment::create(array_merge([
            'code_unique' => $code,
            'designation' => "Moniteur {$code}",
            'quantite' => 1,
            'etat' => 'en stock',
        ], $overrides));
    }

    private function makeMaintenance(Equipment $equipment, array $attributes = []): Maintenance
    {
        return Maintenance::create(array_merge([
            'type_maintenance' => 'Préventive',
            'date_prevue' => '2026-12-01',
            'statut' => 'planifiée',
            'equipement_id' => $equipment->id,
        ], $attributes));
    }

    // ---- État de l'équipement : « en maintenance » dès la date prévue ----

    public function test_planning_a_future_maintenance_keeps_the_equipment_available(): void
    {
        $equipment = $this->makeEquipment();

        $this->actingAs($this->makeAdmin())->post(route('maintenances.store'), [
            'equipement_id' => $equipment->id,
            'type_maintenance' => 'Préventive',
            'date_prevue' => '2027-03-01',
            'statut' => 'planifiée',
        ])->assertRedirect(route('maintenances.index'));

        $this->assertSame('en stock', $equipment->fresh()->etat);
    }

    public function test_planning_a_maintenance_due_today_puts_the_equipment_in_maintenance(): void
    {
        $equipment = $this->makeEquipment();

        $this->actingAs($this->makeAdmin())->post(route('maintenances.store'), [
            'equipement_id' => $equipment->id,
            'type_maintenance' => 'Préventive',
            'date_prevue' => '2026-12-09',
            'statut' => 'planifiée',
        ]);

        $this->assertSame('en maintenance', $equipment->fresh()->etat);
    }

    public function test_daily_command_puts_equipment_in_maintenance_when_the_planned_date_arrives(): void
    {
        $due = $this->makeEquipment('EQ-DUE');
        $this->makeMaintenance($due, ['date_prevue' => '2026-12-09']);
        $future = $this->makeEquipment('EQ-FUTURE');
        $this->makeMaintenance($future, ['date_prevue' => '2027-01-15']);

        $this->artisan('gmao:refresh-equipment-status')->assertSuccessful();

        $this->assertSame('en maintenance', $due->fresh()->etat);
        $this->assertSame('en stock', $future->fresh()->etat);
    }

    public function test_status_refresh_command_is_scheduled_daily(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('gmao:refresh-equipment-status')
            ->assertSuccessful();
    }

    // ---- 2. Maintenance préventive récurrente ----

    public function test_completing_a_recurring_maintenance_plans_the_next_occurrence(): void
    {
        $admin = $this->makeAdmin();
        $equipment = $this->makeEquipment();
        $maintenance = $this->makeMaintenance($equipment, [
            'periodicite_mois' => 6,
            'technicien_id' => $admin->id,
            'description' => 'Contrôle sécurité électrique',
        ]);

        $this->actingAs($admin)->put(route('maintenances.update', $maintenance), [
            'type_maintenance' => 'Préventive',
            'statut' => 'terminée',
            'date_execution' => '2026-12-05',
            'technicien_id' => $admin->id,
            'description' => 'Contrôle sécurité électrique',
            'periodicite_mois' => 6,
        ])->assertRedirect(route('maintenances.index'));

        $next = Maintenance::where('maintenance_origine_id', $maintenance->id)->sole();
        $this->assertSame('2027-06-05', $next->date_prevue->toDateString());
        $this->assertSame('planifiée', $next->statut);
        $this->assertSame('Préventive', $next->type_maintenance);
        $this->assertSame(6, $next->periodicite_mois);
        $this->assertSame($admin->id, $next->technicien_id);
        $this->assertSame($equipment->id, $next->equipement_id);
        $this->assertSame('en stock', $equipment->fresh()->etat);
        $this->assertTrue(ActivityLog::where('entity_id', $next->id)->where('type_action', 'CREATE')->exists());
    }

    public function test_saving_a_completed_recurring_maintenance_twice_does_not_duplicate_the_next_occurrence(): void
    {
        $admin = $this->makeAdmin();
        $maintenance = $this->makeMaintenance($this->makeEquipment(), ['periodicite_mois' => 3]);
        $payload = [
            'type_maintenance' => 'Préventive',
            'statut' => 'terminée',
            'date_execution' => '2026-12-05',
            'periodicite_mois' => 3,
        ];

        $this->actingAs($admin)->put(route('maintenances.update', $maintenance), $payload);
        $this->put(route('maintenances.update', $maintenance), $payload);

        $this->assertSame(1, Maintenance::where('maintenance_origine_id', $maintenance->id)->count());
    }

    public function test_completing_a_one_off_maintenance_plans_nothing(): void
    {
        $maintenance = $this->makeMaintenance($this->makeEquipment());

        $this->actingAs($this->makeAdmin())->put(route('maintenances.update', $maintenance), [
            'type_maintenance' => 'Préventive',
            'statut' => 'terminée',
            'date_execution' => '2026-12-05',
        ]);

        $this->assertSame(1, Maintenance::count());
    }

    public function test_recording_an_already_completed_recurring_maintenance_plans_the_next_one(): void
    {
        $equipment = $this->makeEquipment();

        $this->actingAs($this->makeAdmin())->post(route('maintenances.store'), [
            'equipement_id' => $equipment->id,
            'type_maintenance' => 'Inspection',
            'date_prevue' => '2026-12-01',
            'date_execution' => '2026-12-02',
            'statut' => 'terminée',
            'periodicite_mois' => 12,
        ])->assertRedirect(route('maintenances.index'));

        $this->assertSame('2027-12-02', Maintenance::where('statut', 'planifiée')->sole()->date_prevue->toDateString());
    }

    public function test_periodicity_must_be_between_one_and_sixty_months(): void
    {
        $equipment = $this->makeEquipment();
        $this->actingAs($this->makeAdmin());

        foreach ([0, 61, 'abc'] as $invalid) {
            $this->post(route('maintenances.store'), [
                'equipement_id' => $equipment->id,
                'type_maintenance' => 'Préventive',
                'date_prevue' => '2027-01-01',
                'statut' => 'planifiée',
                'periodicite_mois' => $invalid,
            ])->assertSessionHasErrors('periodicite_mois');
        }
    }

    public function test_maintenance_form_offers_periodicity_and_duration_fields(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get(route('maintenances.create'))
            ->assertOk()
            ->assertSee('name="periodicite_mois"', false)
            ->assertSee('name="duree_intervention_heures"', false)
            ->assertSee('name="temps_arret_heures"', false);
    }

    // ---- 3. Durées et indicateurs de fiabilité ----

    public function test_intervention_duration_and_downtime_are_recorded(): void
    {
        $maintenance = $this->makeMaintenance($this->makeEquipment(), ['type_maintenance' => 'Corrective']);

        $this->actingAs($this->makeAdmin())->put(route('maintenances.update', $maintenance), [
            'type_maintenance' => 'Corrective',
            'statut' => 'terminée',
            'date_execution' => '2026-12-05',
            'duree_intervention_heures' => '2.5',
            'temps_arret_heures' => '36',
        ])->assertRedirect(route('maintenances.index'));

        $maintenance->refresh();
        $this->assertEquals(2.5, $maintenance->duree_intervention_heures);
        $this->assertEquals(36, $maintenance->temps_arret_heures);
    }

    public function test_negative_durations_are_rejected(): void
    {
        $maintenance = $this->makeMaintenance($this->makeEquipment());

        $this->actingAs($this->makeAdmin())->put(route('maintenances.update', $maintenance), [
            'type_maintenance' => 'Préventive',
            'statut' => 'en cours',
            'duree_intervention_heures' => '-1',
            'temps_arret_heures' => '-3',
        ])->assertSessionHasErrors(['duree_intervention_heures', 'temps_arret_heures']);
    }

    private function equipmentWithHistory(): Equipment
    {
        // 100 jours de service = 2 400 h
        $equipment = $this->makeEquipment('EQ-REL', ['date_acquisition' => now()->subDays(100)->toDateString()]);
        $this->makeMaintenance($equipment, ['type_maintenance' => 'Corrective', 'statut' => 'terminée', 'date_execution' => '2026-11-01', 'duree_intervention_heures' => 2, 'temps_arret_heures' => 10]);
        $this->makeMaintenance($equipment, ['type_maintenance' => 'Réparation', 'statut' => 'terminée', 'date_execution' => '2026-11-20', 'duree_intervention_heures' => 4, 'temps_arret_heures' => 30]);
        $this->makeMaintenance($equipment, ['type_maintenance' => 'Préventive', 'statut' => 'terminée', 'date_execution' => '2026-11-25', 'duree_intervention_heures' => 1, 'temps_arret_heures' => 0]);
        $this->makeMaintenance($equipment, ['type_maintenance' => 'Corrective', 'statut' => 'planifiée', 'date_prevue' => '2026-12-20', 'duree_intervention_heures' => 50]);

        return $equipment;
    }

    public function test_reliability_metrics_are_computed_from_completed_interventions(): void
    {
        $metrics = ReliabilityMetrics::forEquipment($this->equipmentWithHistory()->load('maintenances'));

        $this->assertSame(3, $metrics['interventions']);
        $this->assertSame(2, $metrics['failures']);
        $this->assertEqualsWithDelta(40.0, $metrics['downtime_hours'], 0.01);
        $this->assertEqualsWithDelta(3.0, $metrics['mttr_hours'], 0.01);
        $this->assertEqualsWithDelta(1180.0, $metrics['mtbf_hours'], 0.01);
        $this->assertEqualsWithDelta(98.33, $metrics['availability_percent'], 0.01);
    }

    public function test_reliability_metrics_without_failure_have_no_mttr_or_mtbf(): void
    {
        $equipment = $this->makeEquipment('EQ-NEW', ['date_acquisition' => now()->subDays(10)->toDateString()]);

        $metrics = ReliabilityMetrics::forEquipment($equipment->load('maintenances'));

        $this->assertSame(0, $metrics['failures']);
        $this->assertNull($metrics['mttr_hours']);
        $this->assertNull($metrics['mtbf_hours']);
        $this->assertEqualsWithDelta(100.0, $metrics['availability_percent'], 0.01);
    }

    public function test_equipment_page_shows_reliability_indicators(): void
    {
        $equipment = $this->equipmentWithHistory();

        $this->actingAs($this->makeAdmin())
            ->get(route('equipements.show', $equipment))
            ->assertOk()
            ->assertSee('Fiabilité')
            ->assertSee('MTTR')
            ->assertSee('MTBF')
            ->assertSee('3,0 h')
            ->assertSee('1 180,0 h')
            ->assertSee('98,3 %');
    }

    public function test_reliability_report_lists_equipment_with_failures_in_the_period(): void
    {
        $this->equipmentWithHistory();
        $this->makeEquipment('EQ-NO-FAILURE');
        $this->actingAs($this->makeAdmin());

        $this->get(route('reports.index'))->assertOk()->assertSee('Fiabilité');

        $this->get(route('reports.show', 'fiabilite'))
            ->assertOk()
            ->assertSee('EQ-REL')
            ->assertDontSee('EQ-NO-FAILURE');

        $this->get(route('reports.show', ['report' => 'fiabilite', 'from' => '2026-11-10', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows): bool => count($rows) === 1 && $rows[0][3] === 1);

        $csv = $this->get(route('reports.csv', 'fiabilite'))->assertOk()->streamedContent();
        $this->assertStringContainsString('EQ-REL', $csv);
    }
}
