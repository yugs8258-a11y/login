<?php

namespace App\Services;

use Illuminate\Support\Facades\Session;

class CaptchaService
{
    /**
     * Generate a new CAPTCHA code (letters and numbers)
     */
    public static function generate(): array
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $code = '';
        
        for ($i = 0; $i < 6; $i++) {
            $code .= $characters[rand(0, strlen($characters) - 1)];
        }

        // Store code in session
        Session::put('captcha_code', strtoupper($code));

        return [
            'code' => strtoupper($code),
        ];
    }

    /**
     * Get the current CAPTCHA code
     */
    public static function getCode(): string
    {
        return Session::get('captcha_code', '');
    }

    /**
     * Verify the CAPTCHA answer (case-insensitive)
     */
    public static function verify($userAnswer): bool
    {
        $correctCode = Session::get('captcha_code');

        if (!$correctCode) {
            return false;
        }

        // Clear the session
        Session::forget('captcha_code');

        return strtoupper($userAnswer) === strtoupper($correctCode);
    }
}
