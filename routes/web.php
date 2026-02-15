<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegisterController;

// Public routes
Route::get('/', function () {
    return view('welcome');
});

// Authentication routes
Route::middleware('guest')->group(function () {
    // Login routes
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit');

    // Registration routes
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->name('register.submit');

    // Email verification routes
    Route::get('/verify-email', [RegisterController::class, 'verifyEmail'])->name('verify.email');
    Route::post('/resend-verification', [RegisterController::class, 'resendVerificationEmail'])->name('verification.resend');
});

// Protected routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    
    // Dashboard route (add this after creating your dashboard controller)
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});
