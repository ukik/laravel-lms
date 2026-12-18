<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 22px; }
        body {
            font-family: "DejaVu Sans", sans-serif;
            color: #1f2937;
            margin: 0;
            text-align: center;
        }
        .certificate {
            border: 7px double #334155;
            padding: 48px 58px;
            min-height: 430px;
        }
        .eyebrow {
            font-size: 12px;
            letter-spacing: 5px;
            text-transform: uppercase;
            color: #64748b;
        }
        h1 {
            margin: 24px 0 10px;
            font-family: "DejaVu Serif", serif;
            font-size: 38px;
            letter-spacing: 2px;
            color: #0f172a;
        }
        .intro { font-size: 15px; margin-top: 30px; }
        .student {
            margin: 16px 0;
            font-family: "DejaVu Serif", serif;
            font-size: 30px;
            font-weight: bold;
            color: #1e293b;
        }
        .course { font-size: 21px; font-weight: bold; margin: 12px 0 28px; }
        .organization { font-size: 16px; color: #475569; }
        .footer {
            margin-top: 42px;
            border-top: 1px solid #cbd5e1;
            padding-top: 16px;
            font-size: 10px;
            color: #64748b;
        }
        .number { font-size: 11px; letter-spacing: 1px; }
    </style>
</head>
<body>
    <div class="certificate">
        <div class="eyebrow">{{ $certificate->organization_name }}</div>
        <h1>Certificate of Completion</h1>
        <div class="intro">This certificate is proudly presented to</div>
        <div class="student">{{ $certificate->student_name }}</div>
        <div class="intro">for successfully completing the course</div>
        <div class="course">{{ $certificate->course_title }}</div>
        <div class="organization">Issued on {{ $certificate->issued_at->format('d F Y') }}</div>
        <div class="footer">
            <div class="number">Certificate No. {{ $certificate->certificate_number }}</div>
            <div>Verify this certificate: {{ $verificationUrl }}</div>
        </div>
    </div>
</body>
</html>
