<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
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
            'login' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'login.required' => 'Введите логин.',
            'password.required' => 'Введите пароль.',
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = [
            'login' => trim((string) $this->input('login')),
            'password' => (string) $this->input('password'),
        ];

        if (! Auth::attempt($credentials)) {
            RateLimiter::hit(
                $this->throttleKey(),
                (int) config('polls.login_lockout_seconds', 60)
            );

            $maxAttempts = (int) config('polls.login_max_attempts', 5);
            if (RateLimiter::tooManyAttempts($this->throttleKey(), $maxAttempts)) {
                $seconds = RateLimiter::availableIn($this->throttleKey());
                throw ValidationException::withMessages([
                    'login' => "Слишком много неудачных попыток входа. Повторите попытку через {$seconds} сек.",
                ]);
            }

            throw ValidationException::withMessages([
                'login' => 'Неверный логин или пароль.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    public function ensureIsNotRateLimited(): void
    {
        $maxAttempts = (int) config('polls.login_max_attempts', 5);
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), $maxAttempts)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => "Слишком много неудачных попыток входа. Повторите попытку через {$seconds} сек.",
        ]);
    }

    public function throttleKey(): string
    {
        $login = mb_strtolower(trim((string) $this->input('login')), 'UTF-8');

        return 'login:' . $login . '|' . $this->ip();
    }
}
