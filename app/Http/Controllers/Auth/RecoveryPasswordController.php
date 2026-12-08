<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AccountRecovery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class RecoveryPasswordController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('Auth/ForgotPassword')
            ->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, AccountRecovery $recovery): RedirectResponse
    {
        $peer = $request->server('REMOTE_ADDR', 'unknown');
        $limit = 'password-recovery:'.hash('sha256', $peer);
        if (RateLimiter::tooManyAttempts($limit, 10)) {
            throw ValidationException::withMessages(['recovery_code' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($limit).' detik.']);
        }
        RateLimiter::hit($limit, 60);

        $data = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'recovery_code' => ['required', 'string', 'max:80'],
            'password' => ['required', 'string', 'confirmed', Password::defaults(), 'max:72', function ($attribute, $value, $fail) {
                if (strlen($value) > 72) {
                    $fail('Kata sandi melebihi batas 72 byte.');
                }
            }],
        ]);
        $recovery->reset($data['username'], $data['recovery_code'], $data['password']);
        $request->session()->put('login_guard_username', $data['username']);

        return redirect()->route('login')->with('status', 'Kata sandi berhasil diganti. Masuk dengan kata sandi baru.');
    }
}
