<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountRecovery
{
    public function issue(User $account, User $issuer): array
    {
        abort_unless($issuer->is_active && $issuer->isAdmin(), 403);

        return DB::transaction(function () use ($account, $issuer) {
            $user = User::lockForUpdate()->findOrFail($account->id);
            if (!$user->is_active) {
                throw ValidationException::withMessages(['account' => 'Akun harus aktif agar dapat dipulihkan.']);
            }

            $code = strtoupper(bin2hex(random_bytes(16)));
            $expiry = now()->addMinutes(30);
            DB::table('account_recovery_codes')->updateOrInsert(['user_id' => $user->id], [
                'issued_by' => $issuer->id,
                'digest' => $this->digest($user, $code),
                'expires_at' => $expiry,
            ]);

            return ['code' => implode('-', str_split($code, 4)), 'expiresAt' => $expiry->toIso8601String()];
        });
    }

    public function reset(string $username, string $code, string $password): void
    {
        $code = strtoupper(preg_replace('/[\s-]+/', '', $code));
        if (!preg_match('/\A[A-F0-9]{32}\z/', $code)) {
            $this->invalidCode();
        }

        $user = DB::transaction(function () use ($username, $code, $password) {
            $user = User::where('username', $username)->lockForUpdate()->first();
            if (!$user || !$user->is_active) {
                $this->invalidCode();
            }

            $record = DB::table('account_recovery_codes')->where('user_id', $user->id)->lockForUpdate()->first();
            if (!$record || Carbon::parse($record->expires_at)->lte(now()) || !hash_equals($record->digest, $this->digest($user, $code))) {
                $this->invalidCode();
            }

            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            DB::table('account_recovery_codes')->where('user_id', $user->id)->delete();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $user->id)->delete();
            }

            return $user;
        });

        event(new PasswordReset($user));
    }

    private function digest(User $user, string $code): string
    {
        return hash_hmac('sha256', $user->id.'|'.$user->getAuthPassword().'|'.$code, config('app.key'));
    }

    private function invalidCode(): never
    {
        throw ValidationException::withMessages([
            'recovery_code' => 'Username atau kode pemulihan tidak valid. Minta kode baru jika sudah kedaluwarsa.',
        ]);
    }
}
