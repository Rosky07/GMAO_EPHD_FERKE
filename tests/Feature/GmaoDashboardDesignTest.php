<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\InterventionRequest;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class GmaoDashboardDesignTest extends TestCase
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

    private function makeEquipment(string $code, string $etat): Equipment
    {
        return Equipment::create([
            'code_unique' => $code,
            'designation' => 'Moniteur '.$code,
            'quantite' => 1,
            'etat' => $etat,
        ]);
    }

    public function test_dashboard_says_nothing_is_urgent_when_there_is_nothing_to_do(): void
    {
        $this->makeEquipment('EQ-1', 'en stock')->update(['seuil_alerte' => 0]);

        $this->actingAs($this->makeTechnician())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('À traiter')
            ->assertSee('Rien d’urgent')
            ->assertSee('100,0 %');
    }

    public function test_dashboard_lists_urgent_requests_and_broken_equipment_first(): void
    {
        $broken = $this->makeEquipment('EQ-1', 'en panne');
        $this->makeEquipment('EQ-2', 'en stock');
        $this->makeEquipment('EQ-3', 'en maintenance');
        $this->makeEquipment('EQ-4', 'en stock');
        $this->makeEquipment('EQ-5', 'retiré');
        InterventionRequest::create([
            'equipement_id' => $broken->id,
            'nom_demandeur' => 'Awa Koné',
            'urgence' => 'urgente',
            'description' => 'Alarme permanente.',
            'statut' => 'nouvelle',
        ]);

        $this->actingAs($this->makeTechnician())->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Rien d’urgent')
            ->assertSeeInOrder(['1 demande(s) urgente(s)', '1 appareil(s) en panne', '1 nouvelle(s) demande(s) d’intervention'])
            ->assertSee(route('equipements.index', ['etat' => 'en panne']), false)
            // 4 appareils en service (le retiré est exclu), 2 indisponibles → 50 %.
            ->assertSee('50,0 %');
    }

    public function test_dashboard_shows_trends_week_planning_category_split_and_my_interventions(): void
    {
        $this->travelTo(now()->startOfWeek()->addDays(2)->setTime(10, 0));
        $user = $this->makeTechnician();
        $category = Category::create(['nom_categorie' => 'Monitorage']);
        $monitor = Equipment::create([
            'code_unique' => 'EQ-MON',
            'designation' => 'Moniteur multiparamétrique',
            'quantite' => 1,
            'etat' => 'distribué',
            'categorie_id' => $category->id,
        ]);
        Maintenance::create([
            'equipement_id' => $monitor->id,
            'type_maintenance' => 'Préventive',
            'date_prevue' => today()->toDateString(),
            'statut' => 'planifiée',
            'user_id' => $user->id,
            'technicien_id' => $user->id,
        ]);
        Maintenance::create([
            'equipement_id' => $monitor->id,
            'type_maintenance' => 'Corrective',
            'date_prevue' => today()->subDay()->toDateString(),
            'date_execution' => today()->subDay()->toDateString(),
            'statut' => 'terminée',
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $response->assertSee('Mes interventions')
            ->assertSee('Planning de la semaine')
            ->assertSee('Répartition par catégorie')
            ->assertSee('Monitorage')
            ->assertSee('Maintenances réalisées')
            ->assertSee('role="search"', false);

        $trends = collect($response->viewData('weeklyTrends'))->keyBy('label');
        $this->assertSame(1, $trends['Maintenances réalisées']['total']);
        $this->assertSame(1, $trends['Pannes déclarées']['total']);
        $this->assertCount(8, $trends['Demandes reçues']['series']);

        $planning = collect($response->viewData('weekPlanning'));
        $this->assertGreaterThanOrEqual(5, $planning->count());
        $this->assertSame(2, $planning->sum(fn (array $day): int => $day['items']->count()));

        $this->assertSame([['label' => 'Monitorage', 'total' => 1, 'color' => '#257de0', 'percent' => 100.0]], $response->viewData('categoryBreakdown'));
    }

    public function test_low_stock_appears_in_the_to_do_list(): void
    {
        $this->makeEquipment('EQ-1', 'en stock');

        $this->actingAs($this->makeTechnician())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('1 article(s) sous le seuil d’alerte')
            ->assertDontSee('Rien d’urgent');
    }

    public function test_navigation_marks_the_current_page_and_uses_svg_icons(): void
    {
        $this->actingAs($this->makeTechnician())->get(route('maintenances.index'))
            ->assertOk()
            ->assertSee('aria-current="page"', false)
            ->assertSee('data-icon="wrench"', false)
            ->assertSee('href="#contenu"', false)
            ->assertDontSee('Votre parc, en un coup d’œil');
    }

    public function test_form_errors_are_shown_under_the_invalid_field(): void
    {
        $response = $this->actingAs($this->makeTechnician())
            ->from(route('maintenances.create'))
            ->followingRedirects()
            ->post(route('maintenances.store'), [])
            ->assertOk()
            ->assertSee('class="mt-1 block text-xs font-medium text-red-700" role="alert"', false)
            ->assertSee('form-control', false);

        $this->assertMatchesRegularExpression('/name="equipement_id"\s+aria-invalid="true"/', $response->getContent());
    }

    public function test_public_report_form_highlights_urgency_and_prevents_double_submit(): void
    {
        $equipment = $this->makeEquipment('EQ-QR', 'distribué');

        $this->get(URL::signedRoute('interventions.public.create', $equipment, absolute: false))
            ->assertOk()
            ->assertSee('has-[:checked]:border-red-600', false)
            ->assertSee('data-loading-text="Envoi en cours…"', false)
            ->assertSee('transmis immédiatement au service biomédical')
            ->assertSee('type="module"', false);
    }

    public function test_equipment_list_keeps_name_visible_and_hides_secondary_columns_on_small_screens(): void
    {
        $this->makeEquipment('EQ-7', 'en stock');

        $this->actingAs($this->makeTechnician())->get(route('equipements.index'))
            ->assertOk()
            ->assertSee('table-sticky-first', false)
            ->assertSee('hidden px-4 py-4 text-slate-600 xl:table-cell', false)
            ->assertDontSee('min-w-[1400px]', false);
    }

    public function test_login_page_shows_biomedical_illustration_and_accessible_pill_fields(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Connectez-vous')
            ->assertSee('Poste de maintenance biomédicale', false)
            ->assertSee('for="email"', false)
            ->assertSee('for="password"', false)
            ->assertSee('data-toggle-password="password"', false)
            ->assertSee('aria-label="Afficher le mot de passe"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee(route('login.store'), false);
    }

    public function test_status_badges_use_semantic_tones_in_lists(): void
    {
        $this->makeEquipment('EQ-9', 'en panne');

        $this->actingAs($this->makeTechnician())->get(route('equipements.index'))
            ->assertOk()
            ->assertSee('data-tone="danger"', false);
    }
}
