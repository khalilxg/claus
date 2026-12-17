<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 11pt; color: #111; }
        .bar { background: #0a7a3d; color: #fff; padding: 26px 36px; }
        .bar table { width: 100%; border-collapse: collapse; }
        .bar td { vertical-align: middle; }
        .qr { background: #fff; padding: 8px; border-radius: 8px; width: 150px; height: 150px; }
        .title { font-size: 24pt; font-weight: bold; margin: 0; }
        .url { font-size: 13pt; margin-top: 6px; }
        .scan { font-size: 10pt; opacity: .9; margin-top: 10px; }
        .logo { height: 34px; margin-bottom: 8px; }
        .content { padding: 22px 40px 30px; }
        h2 { font-size: 13pt; margin: 18px 0 6px; padding-bottom: 3px; border-bottom: 2px solid {{ $brand['accent'] }}; }
        ol { margin: 0; padding-left: 20px; }
        li { margin: 3px 0; }
        .foot { position: fixed; bottom: 14px; left: 40px; right: 40px; font-size: 8.5pt; color: #777; text-align: center; }
        .poster { page-break-before: always; text-align: center; padding-top: 90px; }
        .poster .big { font-size: 34pt; font-weight: bold; margin: 20px 0 10px; }
        .poster .qrbig { width: 360px; height: 360px; border: 10px solid #0a7a3d; border-radius: 16px; padding: 10px; }
    </style>
</head>
<body>
    <div class="bar">
        <table>
            <tr>
                <td>
                    @if ($logo)<img class="logo" src="{{ $logo }}"><br>@endif
                    <div class="title">{{ $shopName }}</div>
                    <div class="url">{{ preg_replace('#^https?://#', '', $shopUrl) }}</div>
                    <div class="scan">Scan the QR code to open the shop. Print this page for your shop window.</div>
                </td>
                <td style="width:170px;text-align:right"><img class="qr" src="{{ $qr }}"></td>
            </tr>
        </table>
    </div>

    <div class="content">
        <p><strong>Your shop manual.</strong> Admin: {{ $adminUrl }}</p>

        @foreach ($sections as $i => $section)
            <h2>{{ $i + 1 }}. {{ $section['title'] }}</h2>
            <ol>
                @foreach ($section['steps'] as $step)
                    <li>{{ $step }}</li>
                @endforeach
            </ol>
        @endforeach
    </div>

    <div class="poster">
        <div style="font-size:14pt;color:#0a7a3d;font-weight:bold">SCAN ME</div>
        <div class="big">{{ $shopName }}</div>
        <img class="qrbig" src="{{ $qr }}">
        <div style="font-size:18pt;margin-top:18px">{{ preg_replace('#^https?://#', '', $shopUrl) }}</div>
    </div>

    <div class="foot">{{ $brand['name'] }} &middot; {{ $brand['support_email'] }}</div>
</body>
</html>
