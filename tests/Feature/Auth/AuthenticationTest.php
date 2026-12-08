<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\LoginCaptcha;
use Inertia\Testing\AssertableInertia as Assert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200)->assertInertia(fn (Assert $page) => $page->where('showDemoAccounts', false));
    }

    public function test_demo_account_hint_requires_local_environment_and_flag(): void
    {
        config(['app.show_demo_accounts' => true]);
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('showDemoAccounts', false));
        app()->instance('env', 'local');
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('showDemoAccounts', true));
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'username' => $user->username,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_login_cooldown_and_captcha_are_enforced_by_the_server(): void
    {
        $this->freezeTime();
        $this->partialMock(LoginCaptcha::class, fn ($mock) => $mock->shouldReceive('createCode')->andReturn('7TQ9W4'));
        $user = User::factory()->create(['is_active' => true]);
        $valid = ['username' => $user->username, 'password' => 'password'];

        $this->from('/login')->post('/login', [...$valid, 'password' => 'wrong'])->assertSessionHasErrors('username');
        $this->from('/login')->post('/login', [...$valid, 'password' => 'wrong'])->assertSessionHasErrors('username');
        $this->get('/login')->assertInertia(fn (Assert $page) =>
            $page->where('guard.requiresCaptcha', false)->where('guard.waitSeconds', 0));

        $this->from('/login')->post('/login', [...$valid, 'password' => 'wrong'])->assertSessionHasErrors('username');
        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->where('guard.waitSeconds', 30)->where('guard.requiresCaptcha', true)->where('guard.username', $user->username));
        $this->travel(29)->seconds();
        $this->from('/login')->post('/login', $valid)->assertSessionHasErrors('username');
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('guard.waitSeconds', 1));
        $this->assertGuest();

        $this->travel(1)->second();
        $this->from('/login')->post('/login', $valid)->assertSessionHasErrors('captcha');
        $challenge = $this->challenge();
        $this->from('/login')->post('/login', [...$valid, 'captcha_id' => $challenge, 'captcha' => 'WRONG1'])
            ->assertSessionHasErrors('captcha');
        $this->from('/login')->post('/login', [...$valid, 'captcha_id' => $challenge, 'captcha' => '7TQ9W4'])
            ->assertSessionHasErrors('captcha');
        $this->assertGuest();

        $new = $this->challenge();
        $this->from('/login')->post('/login', [
            ...$valid, 'password' => 'wrong', 'captcha_id' => $new, 'captcha' => '7TQ9W4',
        ])->assertSessionHasErrors('username');
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('guard.waitSeconds', 30));
        $this->travel(30)->seconds();

        $fresh = $this->challenge();
        $this->from('/login')->post('/login', [...$valid, 'captcha_id' => $fresh, 'captcha' => '7tq9w4'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');
        $this->from('/login')->post('/login', $valid)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    private function challenge(): string
    {
        $token = '';
        $response = $this->get('/login')->assertOk();
        $sessionCookie = config('session.cookie');
        $this->withCookie($sessionCookie, $response->getCookie($sessionCookie)->getValue());
        $response->assertInertia(function (Assert $page) use (&$token) {
            $page->where('guard.waitSeconds', 0)->where('guard.requiresCaptcha', true)
                ->where('guard.captcha.image', fn ($url) => str_starts_with($url, 'data:image/png;base64,'))
                ->where('guard.captcha.id', function ($id) use (&$token) {
                    $token = $id;
                    return is_string($id) && $id !== '';
                });
        });
        return $token;
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
