<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    /**
     * Progressive lockout durations in seconds: 5m -> 15m -> 30m -> 60m.
     */
    private const LOCKOUT_SECONDS = [300, 900, 1800, 3600];
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            $strikes = (int) Cache::get($this->strikeKey(), 0);
            $decaySeconds = self::LOCKOUT_SECONDS[min($strikes, count(self::LOCKOUT_SECONDS) - 1)];

            RateLimiter::hit($this->throttleKey(), $decaySeconds);
            RateLimiter::hit($this->emailThrottleKey(), $decaySeconds);

            if ($this->hasExceededAttempts()) {
                Cache::put(
                    $this->strikeKey(),
                    min($strikes + 1, count(self::LOCKOUT_SECONDS) - 1),
                    now()->addHours(24)
                );
            }

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        RateLimiter::clear($this->emailThrottleKey());
        Cache::forget($this->strikeKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! $this->hasExceededAttempts()) {
            return;
        }

        event(new Lockout($this));

        $seconds = max(
            RateLimiter::availableIn($this->throttleKey()),
            RateLimiter::availableIn($this->emailThrottleKey())
        );
        $minutes = max(1, (int) ceil($seconds / 60));

        throw ValidationException::withMessages([
            'email' => "Terlalu banyak percobaan login yang gagal. Silakan coba lagi dalam {$minutes} menit ({$seconds} detik).",
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }

    public function emailThrottleKey(): string
    {
        return 'login-email:'.Str::transliterate(Str::lower($this->string('email')));
    }

    public function strikeKey(): string
    {
        return 'login-strikes:'.Str::transliterate(Str::lower($this->string('email')));
    }

    private function hasExceededAttempts(): bool
    {
        return RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)
            || RateLimiter::tooManyAttempts($this->emailThrottleKey(), self::MAX_ATTEMPTS);
    }
}
