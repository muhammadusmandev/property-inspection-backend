
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Email Verification</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f4f4f4; padding: 30px;">

    <div style="max-width: 500px; margin: auto; background: #ffffff; padding: 30px; border-radius: 10px;">

        <h2 style="color: #333;">
            Hello {{ $name }},
        </h2>

        @if($intent === 'password_reset')
            <p style="color: #555; font-size: 15px;">We received a request to reset your password.</p>
            <p style="color: #555; font-size: 15px;">Use the following OTP to reset your password:</p>
        @else
            <p style="color: #555; font-size: 15px;">Thank you for registering with us.</p>
            <p style="color: #555; font-size: 15px;">Use the following OTP to verify your email address:</p>
        @endif

        <div style="background: #f1f5f9; padding: 20px; text-align: center; border-radius: 8px; margin: 25px 0;">
            <h1 style="letter-spacing: 8px; color: #2563eb; margin: 0;">
                {{ $otp }}
            </h1>

        </div>

        <p style="color: #555;">
            This OTP will expire in 30 minutes.
        </p>

        <p style="color: #777; font-size: 13px;">
            If you did not request this verification, please ignore this email.
        </p>

        <hr>

        <p style="color: #999; font-size: 12px;">
            © {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </p>

    </div>

</body>
</html>
