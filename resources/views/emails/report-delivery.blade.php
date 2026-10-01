
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Inspection Report</title>
</head>

<body style="font-family: Arial, sans-serif; background: #f4f4f4; padding: 30px;">
    <div style="max-width: 500px; margin: auto; background: #ffffff; padding: 30px; border-radius: 10px;">
        <h2 style="color: #333;">
            Hello {{ $contact->name }},
        </h2>

        <p style="color: #555; font-size: 15px;">
            Please find attached the inspection report for your reference.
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
            The inspection report is attached to this email as a PDF document.
        </p>

        <p style="color: #555; font-size: 15px;">
            Thank you.
        </p>
        <hr>
        <p style="color: #999; font-size: 12px;">
            © {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </p>

    </div>

</body>
</html>
