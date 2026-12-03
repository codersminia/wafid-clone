<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ $timingWord }}'s Case Reminder</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            width: 100% !important;
            background-color: #f7f9fc;
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #1e1e2d;
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
        }

        table {
            border-collapse: collapse;
        }

        img {
            max-width: 100%;
            height: auto;
            border: 0;
        }

        .email-wrapper {
            width: 100%;
            background-color: #f7f9fc;
            padding: 28px 12px;
        }

        .email-card {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 28px rgba(0, 0, 0, 0.08);
        }

        .top-bar {
            height: 6px;
            background-color: #3699ff;
            line-height: 6px;
            font-size: 6px;
        }

        .email-header {
            padding: 28px 28px;
            background-color: #1a1a27;
            text-align: center;
            color: #ffffff;
        }

        .email-logo {
            max-width: 170px;
            height: auto;
            margin-bottom: 14px;
            filter: brightness(0) invert(1);
        }

        .badge {
            display: inline-block;
            background-color: #243b55;
            color: #7cc0ff;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 5px 12px;
            border-radius: 20px;
        }

        .header-title {
            margin: 12px 0 0;
            font-size: 21px;
            line-height: 1.3;
            font-weight: 700;
            color: #ffffff;
        }

        .email-content {
            padding: 26px 28px;
        }

        .date-box {
            background-color: #fff8e6;
            border: 1px solid #ffe08a;
            border-radius: 8px;
            padding: 15px 18px;
            margin-bottom: 20px;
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
            line-height: 1.3;
        }

        table.details {
            width: 100%;
            table-layout: fixed;
        }

        table.details td {
            padding: 11px 0;
            border-bottom: 1px solid #eef0f5;
            font-size: 14px;
            line-height: 1.45;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.details td.label {
            width: 36%;
            color: #7e8299;
            font-weight: 600;
            padding-right: 10px;
        }

        table.details td.val {
            width: 64%;
            color: #1e1e2d;
            font-weight: 600;
        }

        .cta-wrap {
            text-align: center;
            margin-top: 24px;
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

        .email-footer {
            padding: 16px 28px;
            background-color: #f8f9fb;
            text-align: center;
            font-size: 12px;
            line-height: 1.4;
            color: #7e8299;
        }

        @media only screen and (max-width: 600px) {
            .email-wrapper {
                padding: 12px 8px !important;
            }

            .email-header {
                padding: 22px 18px !important;
            }

            .header-title {
                font-size: 18px !important;
            }

            .email-content {
                padding: 20px 18px !important;
            }

            .date-box {
                padding: 12px 14px !important;
            }

            .date-box-value {
                font-size: 16px !important;
            }

            table.details,
            table.details tbody,
            table.details tr,
            table.details td.label,
            table.details td.val {
                display: block !important;
                width: 100% !important;
            }

            table.details tr {
                padding: 9px 0 !important;
                border-bottom: 1px solid #eef0f5 !important;
            }

            table.details td.label {
                padding: 0 0 2px !important;
                border-bottom: none !important;
                font-size: 11.5px !important;
                text-transform: uppercase !important;
                letter-spacing: 0.4px !important;
            }

            table.details td.val {
                padding: 0 !important;
                border-bottom: none !important;
                font-size: 14px !important;
            }

            .cta-btn {
                display: block !important;
                width: 100% !important;
                text-align: center !important;
                padding: 13px 16px !important;
            }

            .email-footer {
                padding: 14px 18px !important;
            }
        }
    </style>
</head>

<body style="margin:0; padding:0; background-color:#f7f9fc;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="email-wrapper"
        style="width:100%; background-color:#f7f9fc;">
        <tr>
            <td align="center" style="padding: 20px 10px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="email-card"
                    style="width:100%; max-width:600px; background-color:#ffffff; border-radius:12px; overflow:hidden;">
                    <tr>
                        <td class="top-bar"
                            style="height:6px; background-color:#3699ff; line-height:6px; font-size:6px;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td class="email-header"
                            style="padding:28px 28px; background-color:#1a1a27; text-align:center; color:#ffffff;">
                            @if($logo)
                                <div style="margin-bottom:12px;">
                                    <img src="{{ $logo }}" alt="Logo" class="email-logo"
                                        style="max-width:170px; height:auto;">
                                </div>
                            @endif
                            <span
                                class="badge">{{ $timingWord === 'Today' ? 'Same-Day Missed Reminder' : '1-Day Case Reminder' }}</span>
                            <h1 class="header-title"
                                style="margin:12px 0 0; font-size:21px; font-weight:700; color:#ffffff;">
                                {{ $reminderTypeLabel }}
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-content" style="padding:26px 28px;">
                            <div class="date-box"
                                style="background-color:#fff8e6; border:1px solid #ffe08a; border-radius:8px; padding:15px 18px; margin-bottom:20px;">
                                <div class="date-box-label"
                                    style="font-size:11px; text-transform:uppercase; letter-spacing:0.6px; color:#9a6b00; font-weight:700;">
                                    Scheduled For {{ $timingWord }}
                                </div>
                                <div class="date-box-value"
                                    style="font-size:18px; font-weight:700; color:#1e1e2d; margin-top:4px;">
                                    {{ $eventDateFormatted }}
                                </div>
                            </div>

                            <table role="presentation" class="details" width="100%" cellpadding="0" cellspacing="0"
                                border="0" style="width:100%; table-layout:fixed;">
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
                                    @php
                                        $cleanWa = preg_replace('/\D/', '', $officeCase->phone);
                                        if ($cleanWa && str_starts_with($cleanWa, '0')) {
                                            $cleanWa = '92' . substr($cleanWa, 1);
                                        }
                                    @endphp
                                    <tr>
                                        <td class="label">Phone / WhatsApp</td>
                                        <td class="val">
                                            @if($cleanWa)
                                                <a href="https://wa.me/{{ $cleanWa }}" target="_blank"
                                                    style="color:#16a34a; text-decoration:none; font-weight:700;">
                                                    {{ $officeCase->phone }}
                                                </a>
                                            @else
                                                {{ $officeCase->phone }}
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                                @if($detailLine)
                                    <tr>
                                        <td class="label">Center / Details</td>
                                        <td class="val">{{ $detailLine }}</td>
                                    </tr>
                                @endif
                                @if($officeCase->assigned_to)
                                    <tr>
                                        <td class="label">Assigned To</td>
                                        <td class="val">{{ $officeCase->assigned_to }}</td>
                                    </tr>
                                @endif
                                @if($officeCase->notes)
                                    <tr>
                                        <td class="label">Notes</td>
                                        <td class="val">{{ $officeCase->notes }}</td>
                                    </tr>
                                @endif
                            </table>

                            <div class="cta-wrap" style="text-align:center; margin-top:24px;">
                                <a href="{{ $caseEditUrl }}" class="cta-btn"
                                    style="display:inline-block; background-color:#3699ff; color:#ffffff; text-decoration:none; font-weight:700; font-size:14px; padding:12px 26px; border-radius:8px;">
                                    Open Case in Admin
                                </a>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-footer"
                            style="padding:16px 28px; background-color:#f8f9fb; text-align:center; font-size:12px; color:#7e8299;">
                            Automated reminder for {{ strtolower($timingWord) }}'s scheduled case date.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>