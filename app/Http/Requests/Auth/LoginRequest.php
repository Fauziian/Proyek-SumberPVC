<?php

namespace App\Http\Requests\Auth;

use App\Services\LoginProtection;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
            'captcha_id' => ['nullable', 'uuid'],
            'captcha' => ['nullable', 'string', 'max:12'],
        ];
    }

    public function authenticate(LoginProtection $protection): void
    {
        $username = trim($this->input('username'));
        $this->session()->put('login_guard_username', $username);
        $scope = $protection->scope($username, $this);

        try {
            Cache::lock($scope.':lock', 10)->block(3, function () use ($protection, $scope, $username) {
                $state = $protection->state($scope);
                if ($state['waitSeconds'] > 0) {
                    event(new Lockout($this));
                    throw ValidationException::withMessages([
                        'username' => 'Terlalu banyak percobaan. Tunggu sebelum mencoba lagi.',
                    ]);
                }

                if ($state['requiresCaptcha'] && !$protection->verifyCaptcha($this, $scope)) {
                    throw ValidationException::withMessages([
                        'captcha' => 'Kode CAPTCHA salah atau kedaluwarsa. Masukkan kode yang baru.',
                    ]);
                }

                if (!Auth::attempt([
                    'username' => $username, 'password' => $this->input('password'), 'is_active' => true,
                ], $this->boolean('remember'))) {
                    $protection->fail($scope);
                    throw ValidationException::withMessages([
                        'username' => 'Username atau kata sandi salah.',
                    ]);
                }

                Auth::user()->update(['last_login_at' => now()]);
                $protection->clear($scope);
                $this->session()->forget('login_guard_username');
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['username' => 'Percobaan lain sedang diproses. Coba lagi sebentar.']);
        }
    }
}
