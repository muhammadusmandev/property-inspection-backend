
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Signature Request</title>
</head>

<body style="font-family: Arial, sans-serif; background: #f4f4f4; padding: 30px;">
    <div style="max-width: 500px; margin: auto; background: #ffffff; padding: 30px; border-radius: 10px;">
        <h2 style="color: #333;">
            Hello {{ $contact->name }},
        </h2>

        <p style="color: #555; font-size: 15px;">
            You have been requested to review and sign the following inspection report.
        </p>

        <div style="background: #f1f5f9; padding: 20px; border-radius: 8px; margin: 25px 0;">
            <p style="color: #555; font-size: 14px; margin-top: 0;">
                <strong>Report:</strong>
                {{ $report->title ?? 'Inspection Report' }}
            </p>

            <p style="color: #555; font-size: 14px; margin-bottom: 0;">
                <strong>Report Date:</strong>
                {{ $report->report_date }}
            </p>

        </div>

        <p style="color: #555; font-size: 15px;">
            Please click the button below to review and sign the report.
        </p>

        <div style="text-align: center; margin: 30px 0;">
            <a href="{{ $signatureUrl }}"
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
                Review & Sign Report
            </a>
        </div>

        <p style="color: #555; font-size: 14px;">
            This signature link will expire after seven days.
        </p>

        <p style="color: #777; font-size: 13px;">
            If you have any questions, please contact us.
        </p>
        <hr>
        <p style="color: #999; font-size: 12px;">
            © {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </p>

    </div>

</body>
</html>
