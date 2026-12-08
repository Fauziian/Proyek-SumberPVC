<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginProtection
{
    public const MAX_FAILURES = 3;
    public const COOLDOWN = 30;

    public function __construct(private LoginCaptcha $captcha) {}

    public function scope(string $username, Request $request): string
    {
        // Gunakan alamat peer dari server, agar header proxy dari klien tidak mereset pembatasan.
        $peer = $request->server('REMOTE_ADDR', 'unknown');

        return 'login-protection:'.hash('sha256', Str::lower(trim($username)).'|'.$peer);
    }

    public function state(string $scope): array
    {
        return [
            'waitSeconds' => max(0, (int) Cache::get($scope.':until', 0) - now()->timestamp),
            'requiresCaptcha' => RateLimiter::tooManyAttempts($scope, self::MAX_FAILURES),
        ];
    }

    public function fail(string $scope): void
    {
        if (RateLimiter::hit($scope, 900) >= self::MAX_FAILURES) {
            Cache::put($scope.':until', now()->timestamp + self::COOLDOWN, self::COOLDOWN);
        }
    }

    public function clear(string $scope): void
    {
        RateLimiter::clear($scope);
        Cache::forget($scope.':until');
    }

    public function view(Request $request): array
    {
        $username = $request->session()->get('login_guard_username', '');
        $scope = $this->scope($username, $request);
        $state = $username === '' ? ['waitSeconds' => 0, 'requiresCaptcha' => false] : $this->state($scope);

        return [
            'username' => $username,
            ...$state,
            'captcha' => $state['requiresCaptcha'] ? $this->captcha->issue($scope, $request->session()->getId()) : null,
        ];
    }

    public function verifyCaptcha(Request $request, string $scope): bool
    {
        return $this->captcha->verify($scope, $request->session()->getId(), $request->input('captcha_id'), $request->input('captcha'));
    }
}
