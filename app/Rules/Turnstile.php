<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;

class Turnstile implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Skip check in testing unless explicitly instructed to run (e.g. Turnstile feature tests)
        if (app()->environment('testing') && ! config('services.turnstile.testing_enabled', false)) {
            return;
        }

        if (empty($value) || ! is_string($value)) {
            $fail('Human verification failed. Please try again.');
            return;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret'   => config('services.turnstile.secret_key'),
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]);

            if (! $response->successful() || $response->json('success') !== true) {
                $fail('Human verification failed. Please try again.');
            }
        } catch (\Throwable $e) {
            // Fail-closed on network errors or connection timeouts
            $fail('Human verification failed. Please try again.');
        }
    }
}
