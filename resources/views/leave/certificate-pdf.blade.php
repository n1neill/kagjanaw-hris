@use('App\Services\Leave\LeaveDays')
@php
    $issuedOn = now();
    $vacation = $rows['vacation']['balance'];
    $sick = $rows['sick']['balance'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Certificate of Leave Credits — {{ $employee->full_name }}</title>
    <style>
        @page { margin: 1.2in 1.3in 1in; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 12pt; color: #000; line-height: 1.2; }
        p { margin: 0; }
        .center { text-align: center; }
        table.letterhead { margin: 0 auto; border-collapse: collapse; }
        table.letterhead td { vertical-align: middle; padding: 0; }
        table.letterhead .seal { width: 1.3in; }
        table.letterhead img { width: 1.05in; height: 1.05in; }
        table.letterhead .lines { text-align: center; }
        sup { font-size: 7pt; }
        .office { margin-top: 0.4in; }
        h1 { font-size: 12pt; font-weight: bold; letter-spacing: 5px; text-align: center; margin: 0.55in 0 0.55in; }
        .salutation { margin-bottom: 0.35in; }
        .body { text-align: justify; text-indent: 0.5in; }
        table.credits { width: 85%; margin: 0.35in 0 0.35in 0.4in; border-collapse: collapse; }
        table.credits td { text-align: center; padding: 0 0 0.2in; }
        .signature { margin-top: 0.85in; margin-left: 60%; text-align: center; }
        .signature .name { font-weight: bold; }
    </style>
</head>
<body>
    <table class="letterhead">
        <tr>
            <td class="seal"><img src="{{ public_path('images/cagdianao-seal.png') }}" alt="Municipality of Cagdianao seal"></td>
            <td class="lines">
                <p>Republic of the Philippines</p>
                <p>Caraga Administrative Region XIII</p>
                <p>Province of Dinagat Islands</p>
                <p>MUNICIPALITY OF CAGDIANAO</p>
            </td>
            <td class="seal"></td>
        </tr>
    </table>

    <p class="office center">Office of the Mayor/Personnel Section</p>

    <h1>CERTIFICATION</h1>

    <p class="salutation">TO WHOM IT MAY CONCERN:</p>

    <p class="body">
        THIS IS TO CERTIFY that according to the records on file by this office,
        the unused vacation leave and sick leave credits of
        <strong>{{ mb_strtoupper(trim(($employee->sex?->honorific() ?? '').' '.$employee->full_name)) }},</strong>
        @if ($employee->position)
            {{ $employee->position->title }}
        @endif
        as of {{ $asOf->format('F j, Y') }} are as follows:
    </p>

    <table class="credits">
        <tr>
            <td style="width: 30%">Vacation Leave</td>
            <td style="width: 8%"></td>
            <td style="width: 26%">Sick Leave</td>
            <td style="width: 8%"></td>
            <td style="width: 28%">Total</td>
        </tr>
        <tr>
            <td>{{ LeaveDays::format($vacation) }}</td>
            <td>+</td>
            <td>{{ LeaveDays::format($sick) }}</td>
            <td>=</td>
            <td>{{ LeaveDays::format($vacation + $sick) }}</td>
        </tr>
    </table>

    <p class="body" style="text-indent: 0">
        Issued this {{ $issuedOn->format('j') }}<sup>{{ $issuedOn->format('S') }}</sup> day of
        <u>{{ $issuedOn->format('F, Y') }}</u> at the Municipality of Cagdianao, Dinagat Islands
        @if ($purpose)
            for {{ $purpose }}.
        @else
            for whatever legal purpose it may serve {{ $employee->sex?->objectPronoun() ?? 'them' }} best.
        @endif
    </p>

    <div class="signature">
        <p class="name">{{ $signatory['name'] }}</p>
        <p>{{ $signatory['title'] }}</p>
    </div>
</body>
</html>
