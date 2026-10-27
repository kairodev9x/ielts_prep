<?php

declare(strict_types=1);

namespace Tests\App\Auth;

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_learner_can_register_and_is_logged_in(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Do Nguyen',
            'email' => 'Learner@Example.com',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
        ])->assertCreated();

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'learner@example.com', 'name' => 'Do Nguyen']);
    }

    public function test_name_email_and_password_are_required(): void
    {
        $this->postJson('/api/register', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/register', [
            'name' => 'Someone',
            'email' => 'taken@example.com',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_password_needs_at_least_eight_characters(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Someone',
            'email' => 'someone@example.com',
            'password' => 'short12',
            'password_confirmation' => 'short12',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);
    }

    public function test_password_must_be_confirmed(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Someone',
            'email' => 'someone@example.com',
            'password' => 'secret-pass',
            'password_confirmation' => 'different-pass',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->assertGuest();
    }

    public function test_registration_is_throttled_per_ip_address(): void
    {
        for ($attempt = 0; $attempt < CreateNewUser::ATTEMPTS_PER_HOUR; $attempt++) {
            $this->postJson('/api/register', [])->assertUnprocessable();
        }

        $this->postJson('/api/register', [
            'name' => 'Do Nguyen',
            'email' => 'learner@example.com',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
        ])->assertTooManyRequests()->assertHeader('Retry-After');
        $this->assertDatabaseMissing('users', ['email' => 'learner@example.com']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->postJson('/api/register', [])
            ->assertUnprocessable();

        $this->travel(61)->minutes();
        $this->postJson('/api/register', [])->assertUnprocessable();
    }
}
