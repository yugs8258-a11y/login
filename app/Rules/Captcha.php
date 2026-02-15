<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;

class Captcha implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$value) {
            $fail('The CAPTCHA verification failed.');
            return;
        }

        try {
            $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => config('services.recaptcha.secret_key'),
                'response' => $value,
            ]);

            $result = $response->json();

            if (!isset($result['success']) || !$result['success']) {
                $fail('The CAPTCHA verification failed.');
            }

            // Check score for v3 (optional - adjust threshold as needed)
            if (isset($result['score']) && $result['score'] < 0.5) {
                $fail('The CAPTCHA verification failed. Please try again.');
            }
        } catch (\Exception $e) {
            \Log::error('CAPTCHA verification error: ' . $e->getMessage());
            $fail('The CAPTCHA verification failed.');
        }
    }
}
