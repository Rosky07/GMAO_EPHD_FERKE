<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class FrenchTranslationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('fr');
    }

    public function test_every_framework_message_is_translated(): void
    {
        foreach (['auth', 'pagination', 'passwords', 'validation'] as $file) {
            $english = require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$file}.php");
            $french = require lang_path("fr/{$file}.php");
            unset($english['custom'], $english['attributes']);

            $missing = array_diff(array_keys(Arr::dot($english)), array_keys(Arr::dot($french)));

            $this->assertSame([], array_values($missing), "Clés non traduites dans lang/fr/{$file}.php");
        }
    }

    public function test_form_errors_are_readable_in_french(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)
            ->from(route('maintenances.create'))
            ->followingRedirects()
            ->post(route('maintenances.store'), ['statut' => 'terminée'])
            ->assertOk()
            ->assertSee('Le champ équipement est obligatoire.')
            ->assertSee('Le champ date prévue est obligatoire.')
            ->assertDontSee('validation.required');
    }

    public function test_date_rules_have_natural_messages(): void
    {
        $validator = Validator::make(
            ['date_reception' => '2999-01-01', 'date_execution' => '2026-01-01'],
            ['date_reception' => 'before_or_equal:today', 'date_execution' => 'after_or_equal:2026-02-01'],
        );

        $this->assertSame([
            'La date de réception ne peut pas être dans le futur.',
            'La date d’exécution ne peut pas être antérieure à la date prévue.',
        ], $validator->errors()->all());
    }
}
