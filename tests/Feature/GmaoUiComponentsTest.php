<?php

namespace Tests\Feature;

use App\Support\StatusStyle;
use Tests\TestCase;

class GmaoUiComponentsTest extends TestCase
{
    public function test_each_status_keeps_a_single_semantic_tone(): void
    {
        $this->assertSame('danger', StatusStyle::tone('en panne'));
        $this->assertSame('danger', StatusStyle::tone('en retard'));
        $this->assertSame('danger', StatusStyle::tone('urgente'));
        $this->assertSame('warning', StatusStyle::tone('en maintenance'));
        $this->assertSame('warning', StatusStyle::tone('nouvelle'));
        $this->assertSame('success', StatusStyle::tone('en stock'));
        $this->assertSame('success', StatusStyle::tone('terminée'));
        $this->assertSame('info', StatusStyle::tone('distribué'));
        $this->assertSame('neutral', StatusStyle::tone('retiré'));
        $this->assertSame('neutral', StatusStyle::tone('valeur inconnue'));
        $this->assertSame('neutral', StatusStyle::tone(null));
        $this->assertSame('danger', StatusStyle::tone('  En Panne '));
    }

    public function test_unknown_tone_falls_back_to_neutral_classes(): void
    {
        $this->assertSame(StatusStyle::badgeClasses('neutral'), StatusStyle::badgeClasses('fuchsia'));
    }

    public function test_badge_shows_text_and_semantic_color(): void
    {
        $view = $this->blade('<x-badge status="en panne" />');

        $view->assertSee('En panne');
        $view->assertSee('data-tone="danger"', false);
        $view->assertSee('bg-red-50', false);
    }

    public function test_badge_accepts_forced_tone_and_custom_text(): void
    {
        $view = $this->blade('<x-badge tone="brand" :dot="false">Préventive</x-badge>');

        $view->assertSee('Préventive');
        $view->assertSee('data-tone="brand"', false);
        $view->assertDontSee('size-1.5 rounded-full', false);
    }

    public function test_button_renders_a_link_when_href_is_given(): void
    {
        $view = $this->blade('<x-button href="/maintenances/create" icon="plus">Planifier</x-button>');

        $view->assertSee('<a href="/maintenances/create"', false);
        $view->assertSee('bg-brand-700', false);
        $view->assertSee('data-icon="plus"', false);
    }

    public function test_button_defaults_to_a_non_submitting_button(): void
    {
        $view = $this->blade('<x-button variant="danger" size="sm">Supprimer</x-button>');

        $view->assertSee('type="button"', false);
        $view->assertSee('text-red-700', false);
        $view->assertSee('min-h-9', false);
    }

    public function test_icon_is_decorative_unless_labelled(): void
    {
        $this->blade('<x-icon name="wrench" />')->assertSee('aria-hidden="true"', false);

        $labelled = $this->blade('<x-icon name="trash" label="Supprimer" />');
        $labelled->assertSee('role="img"', false);
        $labelled->assertSee('aria-label="Supprimer"', false);

        $this->assertSame('', trim((string) $this->blade('<x-icon name="inexistante" />')));
    }

    public function test_card_links_its_heading_for_screen_readers(): void
    {
        $view = $this->blade('<x-card title="Alertes de stock" description="Sous le seuil">Contenu</x-card>');

        $html = (string) $view;
        preg_match('/aria-labelledby="([^"]+)"/', $html, $matches);

        $this->assertNotEmpty($matches);
        $this->assertStringContainsString('id="'.$matches[1].'"', $html);
        $view->assertSee('Sous le seuil');
        $view->assertSee('Contenu');
    }

    public function test_field_shows_required_marker_and_error_under_the_input(): void
    {
        $view = $this->withViewErrors(['date_prevue' => 'La date prévue est obligatoire.'])
            ->blade('<x-field label="Date prévue" name="date_prevue" required hint="jj/mm/aaaa"><input id="date_prevue" name="date_prevue" class="form-control"></x-field>');

        $view->assertSee('for="date_prevue"', false);
        $view->assertSee('(obligatoire)');
        $view->assertSee('id="date_prevue-hint"', false);
        $view->assertSeeInOrder(['<input', 'La date prévue est obligatoire.'], false);
        $view->assertSee('role="alert"', false);
    }
}
