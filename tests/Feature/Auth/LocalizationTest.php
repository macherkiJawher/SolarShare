<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_authentication_forms_are_in_french(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Connexion')
            ->assertSee('Adresse e-mail')
            ->assertSee('Mot de passe oublié ?');

        $this->get('/register')
            ->assertOk()
            ->assertSee('Créer un compte')
            ->assertSee('Téléphone')
            ->assertSee('Adresse');
    }

    public function test_password_validation_feedback_is_in_french(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'Amina Ben Ali',
            'email' => 'amina@example.com',
            'password' => 'Solarshare123',
            'password_confirmation' => 'Solarshare123',
        ])->assertSessionHasErrors('password');

        $message = session('errors')->first('password');

        $this->assertStringContainsString('symbole', $message);
    }
}
