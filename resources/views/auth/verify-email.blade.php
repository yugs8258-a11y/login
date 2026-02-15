<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Email</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .verify-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 450px;
            text-align: center;
        }

        .icon {
            font-size: 64px;
            margin-bottom: 20px;
        }

        h1 {
            color: #333;
            margin-bottom: 15px;
            font-size: 28px;
        }

        p {
            color: #666;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .email-badge {
            background: #f5f5f5;
            padding: 12px 20px;
            border-radius: 5px;
            margin: 20px 0;
            color: #667eea;
            font-weight: 600;
        }

        .info-box {
            background-color: #f0f4ff;
            border-left: 4px solid #667eea;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
            color: #555;
            font-size: 14px;
        }

        .resend-form {
            margin-top: 20px;
        }

        button.resend-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        button.resend-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .footer-links {
            margin-top: 20px;
        }

        .footer-links a {
            color: #667eea;
            text-decoration: none;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="verify-container">
        <div class="icon">✉️</div>
        <h1>Verify Your Email</h1>
        <p>{{ $message }}</p>
        <div class="email-badge">{{ $email }}</div>

        <div class="info-box">
            <strong>What's next?</strong><br>
            We've sent a verification link to your email address. Please click on it to verify your email and complete your registration.
        </div>

        <div class="info-box">
            <strong>Didn't receive the email?</strong><br>
            Check your spam folder or click the button below to resend the verification email.
        </div>

        <div class="resend-form">
            <form action="{{ route('verification.resend') }}" method="POST">
                @csrf
                <input type="hidden" name="email" value="{{ $email }}">
                <button type="submit" class="resend-btn">Resend Verification Email</button>
            </form>
        </div>

        <div class="footer-links">
            <p>Back to <a href="{{ route('login') }}">Login</a></p>
        </div>
    </div>
</body>
</html>
