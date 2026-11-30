<?php

namespace App\Actions\Admin;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttemptAdminLogin
{
    /** Failed attempts allowed per email + IP before a lockout. */
    public const MAX_ATTEMPTS = 5;

    /** Failed attempts allowed per IP (any email) before a lockout. */
    public const MAX_ATTEMPTS_PER_IP = 20;

    /** Lockout window in seconds. */
    public const DECAY_SECONDS = 60;

    /**
     * Validate the credentials, check the rate limits and sign in an admin user.
     *
     * Non-admin users and wrong passwords get the same generic error,
     * and both count towards the email + IP and the per-IP limits.
     *
     * @param  array{email?: mixed, password?: mixed, remember?: mixed}  $input
     *
     * @throws ValidationException
     */
    public function handle(array $input, Request $request): void
    {
        $data = Validator::make($input, [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['boolean'],
        ], [], [
            'email' => __('admin.login.email'),
            'password' => __('admin.login.password'),
        ])->validate();

        $ip = (string) $request->ip();
        $limits = [
            $this->throttleKey($data['email'], $ip) => self::MAX_ATTEMPTS,
            $this->ipThrottleKey($ip) => self::MAX_ATTEMPTS_PER_IP,
        ];

        foreach ($limits as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                event(new Lockout($request));

                throw ValidationException::withMessages([
                    'email' => __('admin.login.throttle', ['seconds' => RateLimiter::availableIn($key)]),
                ]);
            }
        }

        $credentials = [
            'email' => $data['email'],
            'password' => $data['password'],
            'is_admin' => true,
        ];

        if (! Auth::guard('web')->attempt($credentials, (bool) ($data['remember'] ?? false))) {
            foreach (array_keys($limits) as $key) {
                RateLimiter::hit($key, self::DECAY_SECONDS);
            }

            throw ValidationException::withMessages([
                'email' => __('admin.login.failed'),
            ]);
        }

        // Only the email + IP counter is reset; the per-IP counter keeps limiting other emails.
        RateLimiter::clear($this->throttleKey($data['email'], $ip));

        // The session helper also works for Livewire calls, where the request may not carry the store.
        session()->regenerate();
    }

    /**
     * Rate-limit key for lower-cased email plus client IP, hashed so the email is not stored in the cache.
     */
    public function throttleKey(string $email, string $ip): string
    {
        return 'admin-login|'.sha1(Str::transliterate(Str::lower($email)).'|'.$ip);
    }

    /**
     * Rate-limit key for the client IP alone, hashed like the email + IP key.
     */
    public function ipThrottleKey(string $ip): string
    {
        return 'admin-login-ip|'.sha1($ip);
    }
}
