<?php

declare(strict_types=1);

namespace Tests\App\Auth;

use App\Models\User;
use App\Notifications\ResetPasswordLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/** SPEC US-03: forgotten password, reset by email. */
final class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_known_email_receives_a_link_to_the_spa(): void
    {
        Notification::fake();
        Config::set('app.frontend_url', 'https://ielts.example');
        $learner = User::factory()->create(['email' => 'learner@example.com']);

        $this->postJson('/api/forgot-password', ['email' => 'Learner@Example.com'])->assertOk();

        Notification::assertSentTo($learner, ResetPasswordLink::class, function (ResetPasswordLink $notification) use ($learner): bool {
            $mail = $notification->toMail($learner);

            return $mail->actionUrl === 'https://ielts.example/reset-password?token='.$notification->token.'&email=learner%40example.com'
                && $mail->subject === 'Đặt lại mật khẩu IELTS Prep';
        });
    }

    public function test_unknown_email_gets_the_same_answer(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'learner@example.com']);

        $known = $this->postJson('/api/forgot-password', ['email' => 'learner@example.com'])->assertOk();
        $unknown = $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com'])->assertOk();
        $tooSoon = $this->postJson('/api/forgot-password', ['email' => 'learner@example.com'])->assertOk();

        $this->assertSame($known->json(), $unknown->json());
        $this->assertSame($known->json(), $tooSoon->json());
        Notification::assertSentTimes(ResetPasswordLink::class, 1);
    }

    public function test_email_is_required(): void
    {
        $this->postJson('/api/forgot-password', ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_valid_link_sets_a_new_password(): void
    {
        $learner = User::factory()->create(['email' => 'learner@example.com', 'password' => 'old-secret']);
        $token = Password::broker()->createToken($learner);

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => 'learner@example.com',
            'password' => 'new-secret',
            'password_confirmation' => 'new-secret',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-secret', $learner->refresh()->password));
        $this->assertGuest();
        $this->postJson('/api/login', ['email' => 'learner@example.com', 'password' => 'new-secret'])->assertOk();
    }

    public function test_link_works_only_once(): void
    {
        $learner = User::factory()->create(['email' => 'learner@example.com']);
        $token = Password::broker()->createToken($learner);
        $reset = ['token' => $token, 'email' => 'learner@example.com', 'password' => 'new-secret', 'password_confirmation' => 'new-secret'];

        $this->postJson('/api/reset-password', $reset)->assertOk();

        $this->postJson('/api/reset-password', [...$reset, 'password' => 'third-secret', 'password_confirmation' => 'third-secret'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
        $this->assertTrue(Hash::check('new-secret', $learner->refresh()->password));
    }

    public function test_expired_link_is_rejected(): void
    {
        $learner = User::factory()->create(['email' => 'learner@example.com', 'password' => 'old-secret']);
        $token = Password::broker()->createToken($learner);
        $this->travel(61)->minutes();

        $this->postJson('/api/reset-password', ['token' => $token, 'email' => 'learner@example.com', 'password' => 'new-secret', 'password_confirmation' => 'new-secret'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
        $this->assertTrue(Hash::check('old-secret', $learner->refresh()->password));
    }

    public function test_new_password_follows_the_registration_rule(): void
    {
        $learner = User::factory()->create(['email' => 'learner@example.com', 'password' => 'old-secret']);
        $token = Password::broker()->createToken($learner);

        $this->postJson('/api/reset-password', ['token' => $token, 'email' => 'learner@example.com', 'password' => 'short12', 'password_confirmation' => 'short12'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
        $this->assertTrue(Hash::check('old-secret', $learner->refresh()->password));
    }
}
