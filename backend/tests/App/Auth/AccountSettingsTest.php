<?php

declare(strict_types=1);

namespace Tests\App\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** SPEC US-02: account details and password change. */
final class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_change_an_account(): void
    {
        $this->putJson('/api/user/profile-information', ['name' => 'X', 'email' => 'x@example.com'])->assertUnauthorized();
        $this->putJson('/api/user/password', [])->assertUnauthorized();
    }

    public function test_learner_updates_name_and_email(): void
    {
        $learner = User::factory()->create(['name' => 'Old Name', 'email' => 'old@example.com']);

        $this->actingAs($learner)
            ->putJson('/api/user/profile-information', ['name' => 'New Name', 'email' => 'New@Example.com'])
            ->assertOk();

        $this->getJson('/api/me')->assertOk()->assertJson(['data' => ['name' => 'New Name', 'email' => 'new@example.com']]);
    }

    public function test_learner_can_keep_their_own_email(): void
    {
        $learner = User::factory()->create(['email' => 'same@example.com']);

        $this->actingAs($learner)
            ->putJson('/api/user/profile-information', ['name' => 'Renamed', 'email' => 'same@example.com'])
            ->assertOk();

        $this->assertDatabaseHas('users', ['id' => $learner->id, 'name' => 'Renamed']);
    }

    public function test_email_of_another_account_is_rejected(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $learner = User::factory()->create(['email' => 'mine@example.com']);

        $this->actingAs($learner)
            ->putJson('/api/user/profile-information', ['name' => 'Someone', 'email' => 'taken@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->assertDatabaseHas('users', ['id' => $learner->id, 'email' => 'mine@example.com']);
    }

    public function test_name_and_a_valid_email_are_required(): void
    {
        $this->actingAs(User::factory()->create())
            ->putJson('/api/user/profile-information', ['name' => '', 'email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email']);
    }

    public function test_learner_changes_password_and_stays_logged_in(): void
    {
        $learner = User::factory()->create(['password' => 'old-secret']);

        $this->actingAs($learner)
            ->putJson('/api/user/password', [
                'current_password' => 'old-secret',
                'password' => 'new-secret',
                'password_confirmation' => 'new-secret',
            ])
            ->assertOk();

        $this->assertAuthenticatedAs($learner);
        $this->assertTrue(Hash::check('new-secret', $learner->refresh()->password));
    }

    public function test_wrong_current_password_changes_nothing(): void
    {
        $learner = User::factory()->create(['password' => 'old-secret']);

        $this->actingAs($learner)
            ->putJson('/api/user/password', [
                'current_password' => 'wrong-secret',
                'password' => 'new-secret',
                'password_confirmation' => 'new-secret',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password'])
            ->assertJsonMissingValidationErrors(['password']);

        $this->assertTrue(Hash::check('old-secret', $learner->refresh()->password));
    }

    public function test_new_password_needs_eight_characters_and_confirmation(): void
    {
        $learner = User::factory()->create(['password' => 'old-secret']);

        $this->actingAs($learner)
            ->putJson('/api/user/password', ['current_password' => 'old-secret', 'password' => 'short12', 'password_confirmation' => 'short12'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $this->actingAs($learner)
            ->putJson('/api/user/password', ['current_password' => 'old-secret', 'password' => 'new-secret', 'password_confirmation' => 'other-secret'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }
}
