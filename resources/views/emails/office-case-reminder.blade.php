<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $timingWord }}'s Case Reminder</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f7f9fc;
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #1e1e2d;
        }
        .wrapper {
            width: 100%;
            background-color: #f7f9fc;
            padding: 36px 12px;
        }
        .card {
            max-width: 600px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 28px rgba(0, 0, 0, 0.08);
        }
        .top-bar {
            height: 6px;
            background-color: #3699ff;
        }
        .header {
            padding: 28px 30px;
            background-color: #1a1a27;
            text-align: center;
            color: #ffffff;
        }
        .header img {
            max-width: 180px;
            height: auto;
            margin-bottom: 14px;
            filter: brightness(0) invert(1);
        }
        .badge {
            display: inline-block;
            background: rgba(54, 153, 255, 0.2);
            color: #7cc0ff;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 5px 12px;
            border-radius: 20px;
        }
        .header h1 {
            margin: 12px 0 0;
            font-size: 21px;
            font-weight: 700;
        }
        .content {
            padding: 28px 30px;
        }
        .date-box {
            background: #fff8e6;
            border: 1px solid #ffe08a;
            border-radius: 8px;
            padding: 16px 18px;
            margin-bottom: 22px;
        }
        .date-box-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #9a6b00;
            font-weight: 700;
        }
        .date-box-value {
            font-size: 18px;
            font-weight: 700;
            color: #1e1e2d;
            margin-top: 4px;
        }
        table.details {
            width: 100%;
            border-collapse: collapse;
        }
        table.details td {
            padding: 10px 0;
            border-bottom: 1px solid #eef0f5;
            font-size: 14px;
            vertical-align: top;
        }
        table.details td.label {
            width: 38%;
            color: #7e8299;
            font-weight: 600;
        }
        table.details td.val {
            color: #1e1e2d;
            font-weight: 600;
        }
        .cta-wrap {
            text-align: center;
            margin-top: 26px;
        }
        .cta-btn {
            display: inline-block;
            background-color: #3699ff;
            color: #ffffff !important;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            padding: 12px 26px;
            border-radius: 8px;
        }
        .footer {
            padding: 18px 30px;
            background: #f8f9fb;
            text-align: center;
            font-size: 12px;
            color: #7e8299;
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="card">
            <div class="top-bar"></div>
            <div class="header">
                @if($logo)
                    <div><img src="{{ $logo }}" alt="Logo"></div>
                @endif
                <span class="badge">{{ $timingWord === 'Today' ? 'Same-Day Missed Reminder' : '1-Day Case Reminder' }}</span>
                <h1>{{ $reminderTypeLabel }}</h1>
            </div>

            <div class="content">
                <div class="date-box">
                    <div class="date-box-label">Scheduled For {{ $timingWord }}</div>
                    <div class="date-box-value">{{ $eventDateFormatted }}</div>
                </div>

                <table class="details">
                    <tr>
                        <td class="label">Case ID</td>
                        <td class="val">#{{ $officeCase->id }} ({{ $officeCase->service_label }})</td>
                    </tr>
                    <tr>
                        <td class="label">Client Name</td>
                        <td class="val">{{ $officeCase->client_name }}</td>
                    </tr>
                    <tr>
                        <td class="label">Passport No</td>
                        <td class="val">{{ $officeCase->passport_no ?: '—' }}</td>
                    </tr>
                    @if($officeCase->phone)
                        <tr>
                            <td class="label">Phone / WhatsApp</td>
                            <td class="val">{{ $officeCase->phone }}</td>
                        </tr>
                    @endif
                    @if($detailLine)
                        <tr>
                            <td class="label">Center / Details</td>
                            <td class="val">{{ $detailLine }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="label">Customer Payment</td>
                        <td class="val">
                            Advance: {{ number_format((float) $officeCase->advance_amount, 0) }} |
                            Remaining: {{ number_format((float) $officeCase->remaining_amount, 0) }}
                        </td>
                    </tr>
                    @if($officeCase->assigned_to)
                        <tr>
                            <td class="label">Assigned To</td>
                            <td class="val">
                                {{ $officeCase->assigned_to }}
                                @if((float) $officeCase->assigned_to_dues > 0)
                                    ({{ $officeCase->dues_type === 'payable' ? 'Payable' : 'Receivable' }}:
                                    {{ number_format((float) $officeCase->pending_dues, 0) }} pending)
                                @endif
                            </td>
                        </tr>
                    @endif
                    @if($officeCase->notes)
                        <tr>
                            <td class="label">Notes</td>
                            <td class="val">{{ $officeCase->notes }}</td>
                        </tr>
                    @endif
                </table>

                <div class="cta-wrap">
                    <a href="{{ $caseEditUrl }}" class="cta-btn">Open Case in Admin</a>
                </div>
            </div>

            <div class="footer">
                Automated reminder for {{ strtolower($timingWord) }}'s scheduled case date.
            </div>
        </div>
    </div>
</body>

</html>
