<?php

namespace Tests\Feature;

use App\Models\Affectation;
use App\Models\Equipment;
use App\Models\InterventionRequest;
use App\Models\Maintenance;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class GmaoInterventionRequestTest extends TestCase
{
    use RefreshDatabase;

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

    private function makeEquipment(string $code = 'EQ-1', array $overrides = []): Equipment
    {
        return Equipment::create(array_merge([
            'code_unique' => $code,
            'designation' => 'Pousse-seringue',
            'quantite' => 1,
            'etat' => 'en stock',
        ], $overrides));
    }

    private function storeUrl(Equipment $equipment): string
    {
        return URL::signedRoute('interventions.public.store', $equipment, absolute: false);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'nom_demandeur' => 'Awa Koné',
            'telephone' => '0700000000',
            'urgence' => 'urgente',
            'description' => 'L’alarme d’occlusion sonne en permanence.',
        ], $overrides);
    }

    private function makeRequest(Equipment $equipment, array $overrides = []): InterventionRequest
    {
        return InterventionRequest::create(array_merge([
            'equipement_id' => $equipment->id,
            'nom_demandeur' => 'Awa Koné',
            'urgence' => 'normale',
            'description' => 'Écran noir au démarrage.',
            'statut' => 'nouvelle',
        ], $overrides));
    }

    // ---- Formulaire public (scan du QR code) ----

    public function test_signed_report_link_opens_the_public_form_with_the_assigned_service(): void
    {
        $equipment = $this->makeEquipment();
        $service = Service::create(['nom_service' => 'Réanimation']);
        Affectation::create([
            'type_mouvement' => 'affectation',
            'quantite' => 1,
            'date_affectation' => now()->toDateString(),
            'equipement_id' => $equipment->id,
            'service_id' => $service->id,
        ]);

        $this->get($equipment->reportUrl())
            ->assertOk()
            ->assertSee('Signaler une panne')
            ->assertSee('Pousse-seringue')
            ->assertSee('EQ-1')
            ->assertSee('value="'.$service->id.'" selected', false);
    }

    public function test_report_link_without_a_valid_signature_is_refused(): void
    {
        $equipment = $this->makeEquipment();

        $this->get(route('interventions.public.create', $equipment))->assertForbidden();
        $this->post(route('interventions.public.store', $equipment), $this->validPayload())->assertForbidden();
        $this->assertSame(0, InterventionRequest::count());
    }

    public function test_report_link_stays_valid_whatever_the_server_address(): void
    {
        $equipment = $this->makeEquipment();
        $path = parse_url($equipment->reportUrl(), PHP_URL_PATH).'?'.parse_url($equipment->reportUrl(), PHP_URL_QUERY);

        $this->get('http://192.168.1.50'.$path)->assertOk();
    }

    public function test_a_breakdown_can_be_reported_without_an_account(): void
    {
        $equipment = $this->makeEquipment();

        $this->post($this->storeUrl($equipment), $this->validPayload())
            ->assertOk()
            ->assertSee('Merci');

        $request = InterventionRequest::sole();
        $this->assertSame($equipment->id, $request->equipement_id);
        $this->assertSame('Awa Koné', $request->nom_demandeur);
        $this->assertSame('urgente', $request->urgence);
        $this->assertSame('nouvelle', $request->statut);
        $this->assertGuest();
    }

    public function test_reporter_name_and_description_are_required(): void
    {
        $equipment = $this->makeEquipment();

        $this->post($this->storeUrl($equipment), $this->validPayload(['nom_demandeur' => '', 'description' => '']))
            ->assertSessionHasErrors(['nom_demandeur', 'description']);
        $this->assertSame(0, InterventionRequest::count());
    }

    public function test_retired_equipment_cannot_be_reported(): void
    {
        $equipment = $this->makeEquipment('EQ-OLD', ['etat' => 'retiré']);

        $this->get($equipment->reportUrl())->assertOk()->assertSee('retiré du service');
        $this->post($this->storeUrl($equipment), $this->validPayload())->assertStatus(410);
        $this->assertSame(0, InterventionRequest::count());
    }

    public function test_public_reports_are_rate_limited(): void
    {
        $equipment = $this->makeEquipment();

        for ($i = 0; $i < 5; $i++) {
            $this->post($this->storeUrl($equipment), $this->validPayload())->assertOk();
        }

        $this->post($this->storeUrl($equipment), $this->validPayload())->assertStatus(429);
        $this->assertSame(5, InterventionRequest::count());
    }

    // ---- Traitement par l'équipe biomédicale ----

    public function test_guest_cannot_see_intervention_requests(): void
    {
        $this->get(route('interventions.index'))->assertRedirect(route('login'));
    }

    public function test_technician_sees_new_requests_in_the_list_menu_and_dashboard(): void
    {
        $this->makeRequest($this->makeEquipment(), ['urgence' => 'urgente']);
        $this->actingAs($this->makeTechnician());

        $this->get(route('interventions.index'))
            ->assertOk()
            ->assertSee('Écran noir au démarrage.')
            ->assertSee('Awa Koné')
            ->assertSee('Urgente');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-new-requests="1"', false)
            ->assertSee('1 nouvelle(s) demande(s) d’intervention');
    }

    public function test_accepting_a_request_creates_a_corrective_maintenance(): void
    {
        $technician = $this->makeTechnician();
        $equipment = $this->makeEquipment();
        $request = $this->makeRequest($equipment);

        $response = $this->actingAs($technician)->post(route('interventions.accept', $request));

        $maintenance = Maintenance::sole();
        $response->assertRedirect(route('maintenances.edit', $maintenance));
        $this->assertSame('Corrective', $maintenance->type_maintenance);
        $this->assertSame('planifiée', $maintenance->statut);
        $this->assertSame(now()->toDateString(), $maintenance->date_prevue->toDateString());
        $this->assertSame($technician->id, $maintenance->technicien_id);
        $this->assertStringContainsString('Écran noir au démarrage.', $maintenance->description);
        $this->assertStringContainsString('Awa Koné', $maintenance->description);

        $request->refresh();
        $this->assertSame('acceptée', $request->statut);
        $this->assertSame($maintenance->id, $request->maintenance_id);
        $this->assertSame($technician->id, $request->traitee_par);
        $this->assertNotNull($request->traitee_le);
        $this->assertSame('en maintenance', $equipment->fresh()->etat);
    }

    public function test_a_processed_request_cannot_be_accepted_again(): void
    {
        $request = $this->makeRequest($this->makeEquipment());
        $this->actingAs($this->makeTechnician());

        $this->post(route('interventions.accept', $request));
        $this->post(route('interventions.accept', $request))->assertSessionHasErrors('demande');

        $this->assertSame(1, Maintenance::count());
    }

    public function test_rejecting_a_request_requires_a_reason(): void
    {
        $request = $this->makeRequest($this->makeEquipment());
        $this->actingAs($this->makeTechnician());

        $this->post(route('interventions.reject', $request), ['motif_rejet' => ''])
            ->assertSessionHasErrors('motif_rejet');
        $this->assertSame('nouvelle', $request->fresh()->statut);

        $this->post(route('interventions.reject', $request), ['motif_rejet' => 'Mauvaise manipulation, aucune panne.'])
            ->assertRedirect(route('interventions.index'));
        $this->assertSame('rejetée', $request->fresh()->statut);
        $this->assertSame(0, Maintenance::count());
    }

    // ---- Étiquettes QR ----

    public function test_equipment_label_contains_a_working_qr_code(): void
    {
        $equipment = $this->makeEquipment();
        $this->actingAs($this->makeTechnician());

        $this->get(route('equipements.show', $equipment))
            ->assertSee(route('equipements.label', $equipment), false);

        $this->get(route('equipements.label', $equipment))
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee('Pousse-seringue')
            ->assertSee('Scannez pour signaler une panne');
    }

    public function test_bulk_labels_page_lists_only_equipment_in_service(): void
    {
        $this->makeEquipment('EQ-ACTIVE');
        $this->makeEquipment('EQ-RETIRED', ['etat' => 'retiré']);

        $this->actingAs($this->makeTechnician())
            ->get(route('equipements.labels'))
            ->assertOk()
            ->assertSee('EQ-ACTIVE')
            ->assertDontSee('EQ-RETIRED');
    }
}
