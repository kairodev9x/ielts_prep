<?php

declare(strict_types=1);

namespace Tests\App\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_learner_can_log_in_with_correct_credentials(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertOk();

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_gives_the_same_error_as_unknown_email(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        $wrongPassword = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'not-it'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $unknownEmail = $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'not-it'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        // SPEC US-01 AC2: do not reveal which field was wrong.
        $this->assertSame($wrongPassword->json('errors.email'), $unknownEmail->json('errors.email'));
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/login', ['email' => $user->email, 'password' => 'not-it'])->assertUnprocessable();
        }

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertTooManyRequests();
    }

    public function test_learner_can_log_out(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'secret-pass'])->assertOk();

        $this->postJson('/api/logout')->assertNoContent();

        $this->assertGuest('web');
    }
}
