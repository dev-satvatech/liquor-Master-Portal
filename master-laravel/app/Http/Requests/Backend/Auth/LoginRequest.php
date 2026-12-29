<?php

namespace App\Http\Requests\Backend\Auth;

use App\Enums\LoginResult;
use App\Http\Middleware\EnsurePortalAccess;
use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS_PER_ACCOUNT = 5;

    private const MAX_ATTEMPTS_PER_IP = 20;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['boolean'],
        ];
    }

    /**
     * Sign the user in. Successful sign-ins are logged by RecordSuccessfulLogin.
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $blockedUser = null;

        // The callback runs only after the password was correct, so "no access" is never shown to a guesser.
        $signedIn = Auth::attemptWhen(
            $this->safe()->only(['email', 'password']),
            function (User $user) use (&$blockedUser): bool {
                $blockedUser = $user->canAccessPortal() ? null : $user;

                return $blockedUser === null;
            },
            $this->boolean('remember'),
        );

        if ($signedIn) {
            RateLimiter::clear($this->accountKey());

            return;
        }

        RateLimiter::hit($this->accountKey());
        RateLimiter::hit($this->ipKey());

        LoginLog::record(
            $this,
            $blockedUser ? LoginResult::Blocked : LoginResult::Failed,
            $this->validated('email'),
            $blockedUser ?? User::firstWhere('email', $this->validated('email')),
        );

        throw ValidationException::withMessages([
            'email' => $blockedUser ? EnsurePortalAccess::MESSAGE : __('auth.failed'),
        ]);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => Str::lower(trim($this->email))]);
        }
    }

    private function ensureIsNotRateLimited(): void
    {
        foreach ([$this->accountKey() => self::MAX_ATTEMPTS_PER_ACCOUNT, $this->ipKey() => self::MAX_ATTEMPTS_PER_IP] as $key => $limit) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                throw ValidationException::withMessages([
                    'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
                ]);
            }
        }
    }

    private function accountKey(): string
    {
        return 'portal-login:'.hash('sha256', $this->validated('email').'|'.$this->ip());
    }

    private function ipKey(): string
    {
        return 'portal-login-ip:'.$this->ip();
    }
}
