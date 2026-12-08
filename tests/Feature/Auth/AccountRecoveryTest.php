<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_issues_single_use_code_and_the_user_can_log_in_after_reset(): void
    {
        config(['session.driver' => 'database']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $user = User::factory()->create(['role' => 'leadership', 'is_active' => true]);
        $route = route('users.recovery-code', $user);

        $this->actingAs($user)->postJson($route)->assertForbidden();
        $this->actingAs($admin)->postJson($route)->assertOk();
        $issued = $this->postJson($route)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $code = $issued->json('code');
        $this->assertMatchesRegularExpression('/\A[A-F0-9]{4}(?:-[A-F0-9]{4}){7}\z/', $code);
        $this->assertDatabaseCount('account_recovery_codes', 1);
        $this->assertNotSame(str_replace('-', '', $code), DB::table('account_recovery_codes')->value('digest'));
        $this->post('/logout');
        $this->get(route('password.request'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/ForgotPassword'));

        DB::table('sessions')->insert(['id' => 'old-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);
        $payload = ['username' => $user->username, 'recovery_code' => strtolower($code),
            'password' => 'NewPassword-PVC', 'password_confirmation' => 'NewPassword-PVC'];

        $this->from(route('password.request'))->post(route('password.recover'), [...$payload, 'password_confirmation' => 'mismatch'])
            ->assertSessionHasErrors('password');
        $this->post(route('password.recover'), $payload)->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseMissing('account_recovery_codes', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);
        $this->assertTrue(Hash::check('NewPassword-PVC', $user->fresh()->password));

        $this->from(route('password.request'))->post(route('password.recover'), $payload)->assertSessionHasErrors('recovery_code');
        $this->from('/login')->post('/login', ['username' => $user->username, 'password' => 'password'])->assertSessionHasErrors('username');
        $this->post('/login', ['username' => $user->username, 'password' => 'NewPassword-PVC'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_reissued_and_expired_codes_cannot_reset_the_password(): void
    {
        $this->freezeTime();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);
        $route = route('users.recovery-code', $user);

        $first = $this->actingAs($admin)->postJson($route)->assertOk()->json('code');
        $second = $this->postJson($route)->assertOk()->json('code');
        $this->assertNotSame($first, $second);
        $this->post('/logout');

        $payload = ['username' => $user->username, 'recovery_code' => $first,
            'password' => 'NewPassword-PVC', 'password_confirmation' => 'NewPassword-PVC'];
        $this->from(route('password.request'))->post(route('password.recover'), $payload)->assertSessionHasErrors('recovery_code');
        $this->travel(30)->minutes();
        $this->from(route('password.request'))->post(route('password.recover'), [
            ...$payload, 'recovery_code' => $second,
        ])->assertSessionHasErrors('recovery_code');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_recovery_limits_repeated_invalid_attempts(): void
    {
        $this->freezeTime();
        $attempt = ['username' => 'akun-demo-uji', 'recovery_code' => str_repeat('A', 32),
            'password' => 'NewPassword-PVC', 'password_confirmation' => 'NewPassword-PVC'];

        for ($i = 0; $i < 10; $i++) {
            $this->from(route('password.request'))->post(route('password.recover'), $attempt)
                ->assertSessionHasErrors('recovery_code');
        }

        $this->from(route('password.request'))->post(route('password.recover'), $attempt)
            ->assertSessionHasErrors(['recovery_code' => 'Terlalu banyak percobaan. Coba lagi dalam 60 detik.']);
    }
}
