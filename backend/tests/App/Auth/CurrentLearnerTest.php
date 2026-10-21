<?php

declare(strict_types=1);

namespace Tests\App\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CurrentLearnerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_returns_the_logged_in_learner_without_secrets(): void
    {
        // fresh(): a model created in the same request would make JsonResource answer 201.
        $user = User::factory()->create(['name' => 'Do Nguyen', 'email' => 'do@example.com'])->fresh();
        $this->assertNotNull($user);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/me')
            ->assertOk()
            ->assertExactJson(['data' => ['id' => $user->id, 'name' => 'Do Nguyen', 'email' => 'do@example.com']]);
    }

    public function test_spa_login_from_the_vite_origin_authenticates_api_requests(): void
    {
        $user = User::factory()->create(['email' => 'do@example.com', 'password' => 'secret-pass']);

        $this->withHeader('Origin', 'http://localhost:5173')
            ->postJson('/api/login', ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertOk();

        $this->withHeader('Origin', 'http://localhost:5173')
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'do@example.com');
    }
}
