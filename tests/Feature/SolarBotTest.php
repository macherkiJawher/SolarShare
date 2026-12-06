<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SolarBotTest extends TestCase
{
    use RefreshDatabase;

    public function test_gemini_receives_a_server_side_key_and_valid_text_is_returned(): void
    {
        config([
            'services.gemini.api_key' => 'fake-gemini-key',
            'services.gemini.model' => 'gemini-test',
        ]);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Bonjour, je suis SolarBot.']]],
                ]],
            ]),
        ]);

        $this->postJson(route('assistant.chat'), ['message' => 'Bonjour'])
            ->assertOk()
            ->assertJsonPath('reply', 'Bonjour, je suis SolarBot.')
            ->assertJsonPath('source', 'gemini')
            ->assertJsonPath('recommendations', []);

        Http::assertSent(fn ($request): bool => $request->hasHeader('x-goog-api-key', 'fake-gemini-key')
            && str_contains($request->url(), 'gemini-test:generateContent')
            && $request->data()['contents'][0]['parts'][0]['text'] === 'Bonjour');
    }

    public function test_missing_key_and_api_errors_use_a_localized_fallback_without_exposing_provider_details(): void
    {
        config(['services.gemini.api_key' => null]);
        Http::fake();

        $this->postJson(route('assistant.chat'), ['message' => 'Hello, how can I save energy?'])
            ->assertOk()
            ->assertJsonPath('source', 'laravel')
            ->assertJsonPath('reply', fn (string $reply): bool => str_contains($reply, 'SolarBot'));
        Http::assertNothingSent();

        config(['services.gemini.api_key' => 'fake-gemini-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([], 503)]);
        $this->postJson(route('assistant.chat'), ['message' => 'Bonjour'])
            ->assertOk()
            ->assertJsonPath('source', 'laravel')
            ->assertJsonPath('reply', fn (string $reply): bool => str_contains($reply, 'SolarBot'));
    }

    public function test_gemini_timeout_uses_the_local_fallback(): void
    {
        config(['services.gemini.api_key' => 'fake-gemini-key']);
        Http::fake(fn () => throw new ConnectionException('Simulated timeout'));

        $this->postJson(route('assistant.chat'), ['message' => 'Bonjour'])
            ->assertOk()
            ->assertJsonPath('source', 'laravel')
            ->assertJsonPath('reply', fn (string $reply): bool => str_contains($reply, 'SolarBot'));
    }

    public function test_invalid_gemini_payload_uses_the_local_fallback(): void
    {
        config(['services.gemini.api_key' => 'fake-gemini-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => []])]);

        $this->postJson(route('assistant.chat'), ['message' => 'Bonjour'])
            ->assertOk()
            ->assertJsonPath('reply', fn (string $reply): bool => str_contains($reply, 'SolarBot'));
    }

    public function test_chat_view_displays_backend_source_for_assistant_replies_only(): void
    {
        config(['services.gemini.api_key' => 'fake-gemini-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Réponse de test Gemini.']]]]],
        ])]);

        $this->postJson(route('assistant.chat'), ['message' => 'Bonjour'])
            ->assertOk()
            ->assertJsonPath('source', 'gemini');

        $this->get(route('assistant.index'))
            ->assertOk()
            ->assertSee('Gemini AI')
            ->assertSee('ss-solarbot-source', false)
            ->assertDontSee('ss-solarbot-user ss-solarbot-source', false);
    }

    public function test_chat_validates_length_and_keeps_only_a_bounded_session_history(): void
    {
        config(['services.gemini.api_key' => null]);

        $this->postJson(route('assistant.chat'), ['message' => str_repeat('x', 2001)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');

        for ($index = 1; $index <= 6; $index++) {
            $this->postJson(route('assistant.chat'), ['message' => "Question $index"])->assertOk();
        }

        $this->assertCount(10, session('solarbot_conversation'));
        $this->assertSame('Question 2', session('solarbot_conversation')[0]['text']);
        $this->assertSame('model', session('solarbot_conversation')[9]['role']);
    }

    public function test_chat_is_rate_limited_per_client(): void
    {
        config(['services.gemini.api_key' => null]);

        for ($index = 0; $index < 10; $index++) {
            $this->postJson(route('assistant.chat'), ['message' => 'Bonjour'])->assertOk();
        }

        $this->postJson(route('assistant.chat'), ['message' => 'Encore'])
            ->assertTooManyRequests();
    }

    public function test_recommendations_only_return_available_matching_equipment_with_database_values(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('equipments/recommendation.png', 'test image');
        $owner = User::factory()->create();
        $available = Equipment::factory()->for($owner, 'owner')->create([
            'name' => 'Panneau solaire catalogue',
            'category' => 'Panneau solaire',
            'brand' => 'Marque réelle',
            'power_watt' => 420,
            'daily_price' => '12.50',
            'location' => 'Lyon',
            'image' => 'equipments/recommendation.png',
            'status' => Equipment::STATUS_AVAILABLE,
        ]);
        Equipment::factory()->for($owner, 'owner')->create([
            'name' => 'Panneau en attente',
            'category' => 'Panneau solaire',
            'status' => Equipment::STATUS_PENDING,
        ]);
        Equipment::factory()->for($owner, 'owner')->create([
            'name' => 'Batterie disponible',
            'category' => 'Batterie',
            'status' => Equipment::STATUS_AVAILABLE,
        ]);

        config(['services.gemini.api_key' => null]);
        $this->postJson(route('assistant.chat'), [
            'message' => 'Je cherche un panneau solaire pour une petite maison.',
        ])
            ->assertOk()
            ->assertJsonPath('recommendations.0.id', $available->id)
            ->assertJsonPath('recommendations.0.name', $available->name)
            ->assertJsonPath('recommendations.0.brand', $available->brand)
            ->assertJsonPath('recommendations.0.power_watt', 420)
            ->assertJsonPath('recommendations.0.daily_price', '12.50')
            ->assertJsonPath('recommendations.0.image_url', '/storage/equipments/recommendation.png')
            ->assertJsonPath('recommendations.0.image_fallback_url', fn (string $url): bool => str_contains($url, 'images/equipment-placeholder.svg'))
            ->assertJsonPath('recommendations.0.url', route('equipment.show', $available, false))
            ->assertJsonMissing(['name' => 'Panneau en attente'])
            ->assertJsonMissing(['name' => 'Batterie disponible']);
    }

    public function test_recommendations_apply_user_budget_and_power_requirements(): void
    {
        $owner = User::factory()->create();
        $matches = Equipment::factory()->for($owner, 'owner')->create([
            'name' => 'Panneau adapté',
            'category' => 'Panneau solaire',
            'power_watt' => 450,
            'daily_price' => '14.00',
            'status' => Equipment::STATUS_AVAILABLE,
        ]);
        Equipment::factory()->for($owner, 'owner')->create([
            'name' => 'Panneau trop cher',
            'category' => 'Panneau solaire',
            'power_watt' => 500,
            'daily_price' => '18.00',
            'status' => Equipment::STATUS_AVAILABLE,
        ]);
        Equipment::factory()->for($owner, 'owner')->create([
            'name' => 'Panneau puissance insuffisante',
            'category' => 'Panneau solaire',
            'power_watt' => 250,
            'daily_price' => '10.00',
            'status' => Equipment::STATUS_AVAILABLE,
        ]);

        config(['services.gemini.api_key' => null]);
        $this->postJson(route('assistant.chat'), [
            'message' => 'Find a solar panel at least 400W under 15 euros.',
        ])
            ->assertOk()
            ->assertJsonCount(1, 'recommendations')
            ->assertJsonPath('recommendations.0.id', $matches->id);
    }

    public function test_no_matching_recommendations_are_reported_without_inventing_listings(): void
    {
        config(['services.gemini.api_key' => 'fake-gemini-key']);
        Http::fake();

        $this->postJson(route('assistant.chat'), [
            'message' => 'Je cherche une éolienne.',
        ])
            ->assertOk()
            ->assertJsonPath('source', 'laravel')
            ->assertJsonPath('recommendations', [])
            ->assertJsonPath('reply', fn (string $reply): bool => str_contains($reply, 'aucun équipement'));

        Http::assertNothingSent();
    }

    public function test_private_user_data_is_not_included_in_gemini_context(): void
    {
        $privateUser = User::factory()->create([
            'email' => 'private.user@example.test',
            'phone' => '555-1234',
            'address' => 'Adresse privée',
        ]);
        $this->actingAs($privateUser);
        config(['services.gemini.api_key' => 'fake-gemini-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Réponse.']]]]],
        ])]);

        $this->postJson(route('assistant.chat'), [
            'message' => 'Comment fonctionne la plateforme ? Mon e-mail private.user@example.test, téléphone +1 555 123 9876, token=secret-value.',
        ])
            ->assertOk();

        Http::assertSent(function ($request): bool {
            $serialized = json_encode($request->data(), JSON_UNESCAPED_UNICODE);

            return ! str_contains($serialized, 'private.user@example.test')
                && ! str_contains($serialized, '555 123 9876')
                && ! str_contains($serialized, 'secret-value')
                && ! str_contains($serialized, 'Adresse privée');
        });
    }

    public function test_recommendation_context_sent_to_gemini_contains_only_available_catalogue_items(): void
    {
        $owner = User::factory()->create();
        $available = Equipment::factory()->for($owner, 'owner')->create([
            'name' => 'Panneau réellement disponible',
            'category' => 'Panneau solaire',
            'description' => 'Fiche technique. Contact private.owner@example.test, token=hidden-token.',
            'status' => Equipment::STATUS_AVAILABLE,
        ]);
        Equipment::factory()->for($owner, 'owner')->create([
            'name' => 'Panneau non disponible',
            'category' => 'Panneau solaire',
            'status' => Equipment::STATUS_SUSPENDED,
        ]);
        config(['services.gemini.api_key' => 'fake-gemini-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Voici une option disponible.']]]]],
        ])]);

        $this->postJson(route('assistant.chat'), ['message' => 'Find a solar panel'])
            ->assertOk()
            ->assertJsonPath('recommendations.0.name', $available->name);

        Http::assertSent(function ($request) use ($available): bool {
            $system = $request->data()['system_instruction']['parts'][0]['text'];

            return str_contains($system, $available->name)
                && ! str_contains($system, 'Panneau non disponible')
                && ! str_contains($system, 'private.owner@example.test')
                && ! str_contains($system, 'hidden-token');
        });
    }

    public function test_energy_calculator_returns_server_calculated_values_and_rejects_zero_divisors(): void
    {
        $this->postJson(route('assistant.calculate'), [
            'daily_kwh' => 5,
            'sun_hours' => 5,
            'efficiency_percent' => 80,
        ])
            ->assertOk()
            ->assertJsonPath('source', 'laravel')
            ->assertJsonPath('result.estimated_kw', 1.25)
            ->assertJsonPath('result.daily_kwh', 5)
            ->assertJsonPath('result.sun_hours', 5)
            ->assertJsonPath('result.efficiency_percent', 80)
            ->assertJsonPath('explanation', fn (string $text): bool => str_contains($text, 'stockage'));

        $this->postJson(route('assistant.calculate'), [
            'daily_kwh' => 5,
            'sun_hours' => 0,
            'efficiency_percent' => 80,
        ])->assertUnprocessable()->assertJsonValidationErrors('sun_hours');
    }

    public function test_description_suggestion_uses_fake_gemini_and_never_saves_equipment(): void
    {
        $this->actingAs(User::factory()->create());
        config(['services.gemini.api_key' => 'fake-gemini-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => 'Panneau solaire 420 W de marque connue.']]],
            ]],
        ])]);

        $this->postJson(route('assistant.equipment-description'), [
            'name' => 'Panneau du jardin',
            'category' => 'Panneau solaire',
            'brand' => 'Marque X',
            'power_watt' => 420,
            'characteristics' => 'Cadre en aluminium',
        ])
            ->assertOk()
            ->assertJsonPath('source', 'gemini')
            ->assertJsonPath('suggestion', 'Panneau solaire 420 W de marque connue.');

        $this->assertDatabaseCount('equipments', 0);
        Http::assertSent(fn ($request): bool => str_contains(
            $request->data()['contents'][0]['parts'][0]['text'],
            'Cadre en aluminium',
        ));
    }

    public function test_description_suggestion_requires_a_verified_authenticated_user_and_validates_facts(): void
    {
        $this->postJson(route('assistant.equipment-description'), [
            'name' => 'Test',
            'category' => 'Panneau solaire',
        ])->assertUnauthorized();

        $unverified = User::factory()->unverified()->create();
        $this->actingAs($unverified)
            ->postJson(route('assistant.equipment-description'), [
                'name' => 'Test',
                'category' => 'Panneau solaire',
            ])->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->postJson(route('assistant.equipment-description'), [
                'name' => '',
                'category' => 'Catégorie inconnue',
                'power_watt' => -5,
            ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'category', 'power_watt']);
    }

    public function test_description_fallback_uses_only_submitted_facts_and_does_not_save(): void
    {
        $this->actingAs(User::factory()->create());
        config(['services.gemini.api_key' => null]);
        Http::fake();

        $this->postJson(route('assistant.equipment-description'), [
            'name' => 'Panneau du jardin',
            'category' => 'Panneau solaire',
            'power_watt' => 300,
            'characteristics' => 'Cadre pliable',
        ])
            ->assertOk()
            ->assertJsonPath('source', 'laravel')
            ->assertJsonPath('suggestion', 'Panneau du jardin. Panneau solaire. Puissance indiquée : 300 W. Cadre pliable.');

        $this->assertDatabaseCount('equipments', 0);
        Http::assertNothingSent();
    }

    public function test_clear_endpoint_removes_only_the_current_session_conversation(): void
    {
        session(['solarbot_conversation' => [['role' => 'user', 'text' => 'Test'] ]]);

        $this->postJson(route('assistant.clear'))
            ->assertOk()
            ->assertJsonPath('message', 'La conversation a été effacée.');

        $this->assertNull(session('solarbot_conversation'));
    }
}
