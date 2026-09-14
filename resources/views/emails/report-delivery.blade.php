
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Inspection Report</title>
</head>
<body>

    <h2>Hello {{ $contact->name }},</h2>

    <p>
        Please find attached the inspection report
        for your reference.
    </p>

    <p>
        <strong>Report:</strong>
        {{ $report->title ?? 'Inspection Report' }}
    </p>

    <p>
        <strong>Report Date:</strong>
        {{ $report->report_date }}
    </p>

    <p>
        The report is attached to this email as a PDF document.
    </p>

    <p>Thank you.</p>

    <p>
        Regards,<br>
        {{ config('app.name') }}
    </p>

</body>
</html>
