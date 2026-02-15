<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\LoginAttempt;
use App\Services\CaptchaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    const MAX_ATTEMPTS = 5;
    const LOCK_TIME_MINUTES = 15;

    /**
     * Show the login form
     */
    public function showLoginForm()
    {
        // Generate a new CAPTCHA question
        CaptchaService::generate();
        return view('auth.login');
    }

    /**
     * Handle login request
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:6',
            'captcha' => 'required|string',
        ]);

        // Verify CAPTCHA
        if (!CaptchaService::verify($credentials['captcha'])) {
            // Regenerate new CAPTCHA for next attempt
            CaptchaService::generate();
            return back()->withErrors([
                'captcha' => 'Incorrect CAPTCHA code. Please try again.',
            ])->withInput($request->only('email'));
        }

        $email = $credentials['email'];
        $ipAddress = $request->ip();

        // Check rate limiting
        $rateLimitCheck = $this->checkRateLimit($email, $ipAddress);
        if ($rateLimitCheck['blocked']) {
            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$rateLimitCheck['remaining_minutes']} minutes.",
            ])->withInput($request->only('email'));
        }

        // Find user
        $user = User::where('email', $email)->first();

        if (!$user || !$this->verifyPassword($credentials['password'], $user->password)) {
            // Record failed attempt
            $this->recordFailedAttempt($email, $ipAddress);
            
            // Regenerate new CAPTCHA for next attempt
            CaptchaService::generate();

            return back()->withErrors([
                'email' => 'Invalid email or password.',
            ])->withInput($request->only('email'));
        }

        // Check if email is verified
        if (!$user->email_verified_at) {
            return back()->withErrors([
                'email' => 'Please verify your email before logging in.',
            ])->withInput($request->only('email'));
        }

        // Clear login attempts on successful login
        LoginAttempt::where('email', $email)
            ->where('ip_address', $ipAddress)
            ->delete();

        // Log the user in
        Auth::login($user, $request->filled('remember'));

        return redirect()->intended(route('dashboard'))->with('status', 'Login successful!');
    }

    /**
     * Check if login is rate limited
     */
    private function checkRateLimit(string $email, string $ipAddress): array
    {
        $attempt = LoginAttempt::where('email', $email)
            ->where('ip_address', $ipAddress)
            ->first();

        if (!$attempt) {
            return ['blocked' => false];
        }

        // Check if currently blocked
        if ($attempt->isBlocked()) {
            $remainingSeconds = $attempt->getRemainingBlockTime();
            $remainingMinutes = ceil($remainingSeconds / 60);

            return [
                'blocked' => true,
                'remaining_minutes' => $remainingMinutes,
            ];
        }

        // Check if we need to block
        if ($attempt->attempts >= self::MAX_ATTEMPTS) {
            $blockedUntil = now()->addMinutes(self::LOCK_TIME_MINUTES);
            $attempt->update([
                'is_blocked' => true,
                'blocked_until' => $blockedUntil,
            ]);

            return [
                'blocked' => true,
                'remaining_minutes' => self::LOCK_TIME_MINUTES,
            ];
        }

        return ['blocked' => false];
    }

    /**
     * Record a failed login attempt
     */
    private function recordFailedAttempt(string $email, string $ipAddress): void
    {
        $attempt = LoginAttempt::where('email', $email)
            ->where('ip_address', $ipAddress)
            ->first();

        if ($attempt) {
            // Reset if first attempt was more than 24 hours ago
            if ($attempt->first_attempt_at->addHours(24)->isPast()) {
                $attempt->update([
                    'attempts' => 1,
                    'first_attempt_at' => now(),
                    'last_attempt_at' => now(),
                    'is_blocked' => false,
                    'blocked_until' => null,
                ]);
            } else {
                $attempt->increment('attempts');
                $attempt->update(['last_attempt_at' => now()]);
            }
        } else {
            LoginAttempt::create([
                'email' => $email,
                'ip_address' => $ipAddress,
                'attempts' => 1,
                'first_attempt_at' => now(),
                'last_attempt_at' => now(),
            ]);
        }
    }

    /**
     * Verify password manually
     */
    private function verifyPassword(string $password, string $hashedPassword): bool
    {
        return password_verify($password, $hashedPassword);
    }

    /**
     * Handle logout
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(route('login'))->with('status', 'Logged out successfully.');
    }
}
