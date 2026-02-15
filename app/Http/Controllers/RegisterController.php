<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CaptchaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    /**
     * Show the registration form
     */
    public function showRegistrationForm()
    {
        // Generate a new CAPTCHA question
        CaptchaService::generate();
        return view('auth.register');
    }

    /**
     * Handle registration
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'captcha' => 'required|string',
        ]);

        // Verify CAPTCHA
        if (!CaptchaService::verify($validated['captcha'])) {
            // Regenerate new CAPTCHA
            CaptchaService::generate();
            return back()->withErrors([
                'captcha' => 'Incorrect CAPTCHA code. Please try again.',
            ])->withInput($request->only('name', 'email'));
        }

        // Create user with unverified email
        $verificationToken = Str::random(60);
        
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt($validated['password']),
            'email_verification_token' => $verificationToken,
        ]);

        // Send verification email
        $this->sendVerificationEmail($user, $verificationToken);

        return view('auth.verify-email', [
            'email' => $user->email,
            'message' => 'Please check your email for verification instructions.',
        ]);
    }

    /**
     * Send verification email via Gmail
     */
    private function sendVerificationEmail(User $user, string $token): void
    {
        $verificationUrl = route('verify.email', [
            'token' => $token,
            'email' => $user->email,
        ]);

        $emailContent = "
            <h2>Welcome to Our Application</h2>
            <p>Hi {$user->name},</p>
            <p>Please verify your email address by clicking the link below:</p>
            <p>
                <a href=\"{$verificationUrl}\" style=\"background-color: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;\">
                    Verify Email Address
                </a>
            </p>
            <p>Or copy this link: {$verificationUrl}</p>
            <p>This link will expire in 24 hours.</p>
            <p>If you didn't create this account, please ignore this email.</p>
        ";

        try {
            Mail::raw($emailContent, function ($message) use ($user) {
                $message->to($user->email)
                    ->subject('Email Verification Required')
                    ->from(config('mail.from.address'), config('mail.from.name'));
            });
        } catch (\Exception $e) {
            \Log::error('Failed to send verification email: ' . $e->getMessage());
        }
    }

    /**
     * Verify email address
     */
    public function verifyEmail(Request $request)
    {
        $token = $request->query('token');
        $email = $request->query('email');

        $user = User::where('email', $email)
            ->where('email_verification_token', $token)
            ->first();

        if (!$user) {
            return view('auth.verify-email-error', [
                'message' => 'Invalid or expired verification link.',
            ]);
        }

        // Check if token is still valid (24 hours)
        if ($user->updated_at->addHours(24)->isPast()) {
            return view('auth.verify-email-error', [
                'message' => 'Verification link has expired. Please register again.',
            ]);
        }

        // Mark email as verified
        $user->update([
            'email_verified_at' => now(),
            'email_verification_token' => null,
        ]);

        return view('auth.verify-email-success', [
            'message' => 'Email verified successfully! You can now login.',
        ]);
    }

    /**
     * Resend verification email
     */
    public function resendVerificationEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return back()->withErrors(['email' => 'User not found.']);
        }

        if ($user->email_verified_at) {
            return back()->withErrors(['email' => 'Email is already verified.']);
        }

        $verificationToken = Str::random(60);
        $user->update(['email_verification_token' => $verificationToken]);

        $this->sendVerificationEmail($user, $verificationToken);

        return back()->with('status', 'Verification email sent. Please check your inbox.');
    }
}
