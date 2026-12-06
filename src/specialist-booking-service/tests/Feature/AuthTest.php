<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\WelcomeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_can_register(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Анна',
            'email' => 'anna@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('users', 1);

        $user = User::query()
            ->where('email', 'anna@example.com')
            ->firstOrFail();

        $this->assertSame('Анна', $user->name);
        $this->assertFalse($user->is_admin);
        $this->assertTrue(Hash::check('SecurePass123!', $user->password));

        $this->assertAuthenticatedAs($user);

        Notification::assertSentTo($user, WelcomeNotification::class);
    }

    public function test_patient_cannot_register_with_existing_email(): void
    {
        Notification::fake();

        $existingUser = User::factory()->create([
            'email' => 'anna@example.com',
        ]);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Другой пациент',
            'email' => $existingUser->email,
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', [
            'id' => $existingUser->id,
            'name' => $existingUser->name,
            'email' => $existingUser->email,
        ]);
        $this->assertGuest();

        Notification::assertNothingSent();
    }

    public function test_patient_cannot_register_with_mismatched_passwords(): void
    {
        Notification::fake();

        $response = $this->from('/register')->post('/register', [
            'name' => 'Анна',
            'email' => 'anna@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'DifferentPass123!',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();

        Notification::assertNothingSent();
    }

    public function test_patient_can_log_in(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('SecurePass123!'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'SecurePass123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_patient_cannot_log_in_with_wrong_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('SecurePass123!'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'WrongPass123!',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_patient_can_log_out(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();

        $this->get('/dashboard')
            ->assertRedirect(route('login'));
    }

    public function test_guest_cannot_open_dashboard(): void
    {
        $this->get('/dashboard')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_patient_cannot_register_with_short_password(): void
    {
        Notification::fake();

        $response = $this->from('/register')->post('/register', [
            'name' => 'Анна',
            'email' => 'anna@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();

        Notification::assertNothingSent();
    }

    public function test_patient_cannot_register_with_invalid_email(): void
    {
        Notification::fake();

        $response = $this->from('/register')->post('/register', [
            'name' => 'Анна',
            'email' => 'not-an-email',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();

        Notification::assertNothingSent();
    }
}
