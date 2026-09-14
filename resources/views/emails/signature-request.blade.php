
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Signature Request</title>
</head>
<body>

    <h2>Hello {{ $contact->name }},</h2>

    <p>
        You have been requested to review and sign
        the following inspection report.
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
        Please click the button below to review
        and sign the report.
    </p>

    <p>
        <a href="{{ $signatureUrl }}"
           style="
                display: inline-block;
                padding: 12px 24px;
                background-color: #2563eb;
                color: #ffffff;
                text-decoration: none;
                border-radius: 5px;
           ">
            Review & Sign Report
        </a>
    </p>

    <p>
        This signature link will expire after seven days.
    </p>

    <p>
        If you have any questions, please contact us.
    </p>

    <p>
        Regards,<br>
        {{ config('app.name') }}
    </p>

</body>
</html>
