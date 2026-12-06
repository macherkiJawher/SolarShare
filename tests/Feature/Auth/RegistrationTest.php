<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\EmailOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.default' => 'smtp']);
        Notification::fake();
    }

    public function test_a_user_can_register_with_optional_contact_details_and_must_verify_email(): void
    {
        $response = $this->post('/register', [
            'name' => 'Amina Ben Ali',
            'email' => 'amina@example.com',
            'phone' => '+216 20 123 456',
            'address' => 'Tunis',
            'role' => 'admin',
            'password' => 'SolarShare1!',
            'password_confirmation' => 'SolarShare1!',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertDatabaseHas('users', [
            'email' => 'amina@example.com',
            'phone' => '+216 20 123 456',
            'address' => 'Tunis',
            'role' => 'user',
            'email_verified_at' => null,
        ]);

        $this->get('/home')->assertRedirect(route('verification.notice'));
        Notification::assertSentTo(
            User::where('email', 'amina@example.com')->firstOrFail(),
            EmailOtpNotification::class,
        );
    }

    public function test_contact_details_are_optional_during_registration(): void
    {
        $this->post('/register', [
            'name' => 'Sami Trabelsi',
            'email' => 'sami@example.com',
            'password' => 'SolarShare1!',
            'password_confirmation' => 'SolarShare1!',
        ])->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('users', [
            'email' => 'sami@example.com',
            'phone' => null,
            'address' => null,
            'role' => 'user',
        ]);
    }

    public function test_registration_rejects_a_weak_password(): void
    {
        $response = $this->post('/register', [
            'name' => 'Amina Ben Ali',
            'email' => 'amina@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'amina@example.com']);
    }
}
