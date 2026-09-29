
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Password Reset</title>
</head>

<body style="font-family: Arial, sans-serif; background: #f4f4f4; padding: 30px;">

    <div style="max-width: 500px; margin: auto; background: #ffffff; padding: 30px; border-radius: 10px;">

        <h2 style="color: #333;">
            Hello {{ $userName }},
        </h2>

        <p style="color: #555; font-size: 15px;">
            We received a request to reset your Inspexly account password.
        </p>

        <p style="color: #555; font-size: 15px;">
            Click the button below to create a new password.
        </p>

        <div style="text-align: center; margin: 30px 0;">

            <a href="{{ $resetUrl }}"
                style="
                    display: inline-block;
                    background: #2563eb;
                    color: #ffffff;
                    text-decoration: none;
                    padding: 14px 30px;
                    border-radius: 6px;
                    font-size: 15px;
                    font-weight: bold;
                ">
                Reset My Password
            </a>

        </div>

        <p style="color: #555; font-size: 14px;">
            This password reset link will expire in 60 minutes.
        </p>

        <p style="color: #777; font-size: 13px;">
            If you did not request a password reset, you can safely ignore this email.
            Your password will remain unchanged.
        </p>

        <hr>

        <p style="color: #999; font-size: 12px;">
            © {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </p>

    </div>

</body>
</html>
