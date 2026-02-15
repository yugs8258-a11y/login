# Laravel Login System - Setup Guide

## Overview
This is a complete login system with:
- ✅ CAPTCHA verification (Google reCAPTCHA v3)
- ✅ Email verification via Gmail
- ✅ Rate limiting (5 failed attempts = 15-minute block)
- ✅ Password hashing & security
- ✅ Session management

---

## Step 1: Environment Configuration

### 1.1 Install Required Packages
```bash
composer require guzzlehttp/guzzle
npm install
```

### 1.2 Update `.env` File
Add the following configuration to your `.env` file:

```env
# Mail Configuration (Gmail Setup)
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your-email@gmail.com
MAIL_FROM_NAME="Your App Name"

# Google reCAPTCHA Keys
RECAPTCHA_SITE_KEY=your-recaptcha-site-key
RECAPTCHA_SECRET_KEY=your-recaptcha-secret-key
```

---

## Step 2: Get Google reCAPTCHA Keys

### 2.1 Generate reCAPTCHA Keys
1. Go to [Google reCAPTCHA Console](https://www.google.com/recaptcha/admin)
2. Sign in with your Google account
3. Click **"+"** to create a new site:
   - **Label:** Your app name
   - **reCAPTCHA type:** Choose **reCAPTCHA v3**
   - **Domains:** Add localhost (development) and your domain (production)
4. Copy the **Site Key** and **Secret Key**

### 2.2 Update Services Configuration
Complete `config/services.php` with:
```php
'recaptcha' => [
    'site_key' => env('RECAPTCHA_SITE_KEY'),
    'secret_key' => env('RECAPTCHA_SECRET_KEY'),
],
```

---

## Step 3: Gmail Setup (Email Verification)

### 3.1 Enable 2-Factor Authentication
1. Go to [Google Account Security](https://myaccount.google.com/security)
2. Enable 2-Step Verification

### 3.2 Generate App Password
1. Go to [App Passwords](https://myaccount.google.com/apppasswords)
2. Select **Mail** and **Windows Computer** (or your device)
3. Google will generate a 16-character password
4. **Copy this password** and use it as `MAIL_PASSWORD` in `.env`

---

## Step 4: Database Setup

### 4.1 Run Migrations
```bash
php artisan migrate
```

This creates:
- `users` table
- `login_attempts` table (for rate limiting)
- `password_reset_tokens` table
- `sessions` table

---

## Step 5: Project Structure

### Controllers
- **LoginController** - Handles login, rate limiting
- **RegisterController** - Handles registration, email verification

### Models
- **User** - User model with email verification
- **LoginAttempt** - Tracks failed login attempts

### Views
- `auth/login.blade.php` - Login form with CAPTCHA
- `auth/register.blade.php` - Registration form with CAPTCHA
- `auth/verify-email.blade.php` - Email verification pending
- `auth/verify-email-success.blade.php` - Email verified successfully
- `auth/verify-email-error.blade.php` - Email verification error
- `dashboard.blade.php` - Protected dashboard page

### Routes
- `GET /login` - Show login form
- `POST /login` - Process login
- `GET /register` - Show registration form
- `POST /register` - Process registration
- `GET /verify-email` - Verify email link
- `POST /resend-verification` - Resend verification email
- `POST /logout` - Logout user
- `GET /dashboard` - Protected dashboard

---

## Step 6: Rate Limiting Details

### How It Works
1. User attempts to login with wrong password
2. System records the attempt in `login_attempts` table
3. After **5 failed attempts**, the user is **blocked for 15 minutes**
4. The block starts counting immediately
5. Once 15 minutes pass, the user can try again
6. Successful login clears all failed attempts

### Configuration
Edit `LoginController.php` to adjust:
```php
const MAX_ATTEMPTS = 5;           // Failed attempts allowed
const LOCK_TIME_MINUTES = 15;     // Block duration
```

---

## Step 7: How to Use

### Register a New Account
1. Go to `/register`
2. Fill in Name, Email, Password
3. Complete CAPTCHA verification
4. Click "Create Account"
5. Check email for verification link
6. Click verification link to activate account

### Login
1. Go to `/login`
2. Enter email and password
3. Complete CAPTCHA verification
4. If login fails 5+ times, wait 15 minutes
5. On success, redirected to `/dashboard`

### Logout
Click "Logout" button on dashboard

---

## Step 8: Testing

### Test Rate Limiting
```bash
# Try logging in with wrong password 5 times
# On 6th attempt, you'll get: "Too many login attempts. Please try again in 15 minutes."
```

### Test Email Verification
```bash
# Use a real Gmail address when registering
# Check the email for verification link
# Click link to verify
```

---

## Step 9: Production Deployment

### Before Going Live
1. ✅ Update `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME`
2. ✅ Get real reCAPTCHA keys for your domain
3. ✅ Use environment-specific `.env` file
4. ✅ Set `APP_ENV=production` in `.env`
5. ✅ Run `php artisan config:cache` and `php artisan route:cache`
6. ✅ Enable HTTPS (required for reCAPTCHA)

---

## Step 10: Security Best Practices

✅ **Passwords**: Hashed using bcrypt
✅ **CAPTCHA**: Prevents automated attacks
✅ **Rate Limiting**: Blocks brute force attacks
✅ **Email Verification**: Confirms valid email ownership
✅ **Sessions**: Secure, httpOnly cookies
✅ **CSRF Protection**: Automatic in forms

---

## Troubleshooting

### "CAPTCHA verification failed"
- Check `RECAPTCHA_SITE_KEY` and `RECAPTCHA_SECRET_KEY` in `.env`
- Ensure domain is whitelisted in reCAPTCHA console

### "Email not sending"
- Verify Gmail App Password is correct
- Enable 2-Factor Authentication on Google account
- Check `config/mail.php` settings

### "User locked out"
- Wait 15 minutes, or manually delete from `login_attempts` table:
  ```bash
  php artisan tinker
  App\Models\LoginAttempt::where('email', 'user@example.com')->delete();
  exit
  ```

### Migrations not running
```bash
# Fresh installation
php artisan migrate:fresh

# If tables exist
php artisan migrate
```

---

## Support
For issues or questions, check Laravel documentation:
- [Laravel Authentication](https://laravel.com/docs/11/authentication)
- [Laravel Validation](https://laravel.com/docs/11/validation)
- [Laravel Mail](https://laravel.com/docs/11/mail)

---

**Last Updated:** February 15, 2026
**Version:** 1.0.0
