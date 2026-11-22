<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="utf-8">
    <style>
        @font-face {
            font-family: 'Nirmala';
            src: url("{{ str_replace('\\', '/', resource_path('fonts/Nirmala.ttf')) }}");
        }
        @page { margin: 10px; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f5eee4; color: #332622; font-family: 'Nirmala', DejaVu Sans, sans-serif; font-size: 11px; }
        .certificate { border: 6px solid #681d19; background: #d49b42; padding: 4px; }
        .inner { position: relative; border: 1px solid #8b4929; background: #fffdf8; overflow: hidden; }
        .watermark { position: absolute; z-index: 0; top: 255px; left: 145px; width: 300px; height: 390px; object-fit: cover; opacity: .09; }
        .inner > *:not(.watermark) { position: relative; z-index: 1; }
        .letterhead { background: #f2b47d; border-bottom: 7px solid #c9411e; padding: 8px 15px 9px; text-align: center; }
        .motto { color: #7c201a; font-size: 9px; font-weight: bold; letter-spacing: .2px; margin-bottom: 4px; }
        .promise { color: #3b2923; font-size: 10px; font-weight: bold; margin-bottom: 5px; }
        .brand-table, .meta, .fields, .footer-table { border-collapse: collapse; width: 100%; }
        .brand-table td { vertical-align: middle; }
        .logo-cell { text-align: center; width: 78px; }
        .logo { height: 74px; max-width: 78px; }
        .community { color: #a3281e; font-size: 23px; font-weight: bold; line-height: 1.2; text-transform: uppercase; }
        .brand-detail { color: #58382a; font-size: 9px; margin-top: 3px; }
        .office { background: #fffdf9; border-bottom: 2px solid #9f3b27; padding: 7px 15px; color: #633025; line-height: 1.45; }
        .office strong { color: #a1281e; font-size: 15px; }
        .meta { background: #fffdf9; border-bottom: 1px solid #b86842; margin: 9px 20px 7px; width: calc(100% - 40px); }
        .meta td { color: #57372b; font-size: 9px; padding: 3px 7px; }
        .meta td:last-child { text-align: right; }
        .ribbon { background: #c52d20; border: 2px solid #efb24f; box-shadow: 0 2px 0 #741c16; margin: 3px auto 10px; padding: 5px 14px 4px; text-align: center; width: 240px; }
        .hindi-title { display: block; margin: 0 auto; width: 190px; }
        .ribbon-label { color: #fff; font-size: 8px; letter-spacing: 1.2px; margin-top: 2px; }
        .content { margin: 0 35px; }
        .fields { background: transparent; margin-bottom: 11px; padding: 3px 0; }
        .fields td { border-bottom: 1px dotted #5e4b40; padding: 4px 0; vertical-align: top; }
        .fields tr:last-child td { border-bottom: 0; }
        .fields td:first-child { color: #2d2723; font-weight: bold; width: 145px; }
        .member { color: #a1251d; font-size: 12px; font-weight: bold; }
        .role { color: #742b21; font-size: 11px; font-weight: bold; }
        .body-copy { color: #332b27; font-size: 10.5px; line-height: 1.55; margin: 9px 0; text-align: justify; }
        .closing { color: #6f2c24; font-size: 10px; font-weight: bold; margin: 6px 0; text-align: center; }
        .certificate-footer { border-top: 1px solid #b8895e; margin: 12px 20px 0; padding: 8px 0 3px; }
        .footer-table td { vertical-align: bottom; }
        .qr { width: 90px; }
        .qr-code { border: 1px solid #d2a666; height: 54px; padding: 2px; width: 54px; }
        .qr-note { color: #6b5145; font-size: 7px; line-height: 1.3; width: 80px; }
        .signature-cell { text-align: right; }
        .signature { border-top: 1px solid #8e6958; display: inline-block; min-width: 175px; padding-top: 4px; text-align: center; font-size: 8.5px; }
        .issuer-name { color: #92271e; font-weight: bold; }
    </style>
</head>
<body>
    <main class="certificate">
        <div class="inner">
            @if($watermarkDataUri)
                <img class="watermark" src="{{ $watermarkDataUri }}" alt="">
            @endif
            <header class="letterhead">
                <div class="motto">Jai Maa Bhawani <span>·</span> Jai Maharana Pratap <span>·</span> Jai Rajputana</div>
                <div class="promise">“An organisation dedicated to the protection and welfare of the Kshatriya community”</div>
                <table class="brand-table">
                    <tr>
                        @if($logoDataUri)
                            <td class="logo-cell"><img class="logo" src="{{ $logoDataUri }}" alt=""></td>
                        @endif
                        <td>
                            <div class="community">{{ $community->name }}</div>
                            <div class="brand-detail">
                                @if($community->headquarters)Headquarters: {{ $community->headquarters }}@endif
                                @if($community->headquarters && $community->phone) · @endif
                                @if($community->phone){{ $community->phone }}@endif
                            </div>
                        </td>
                    </tr>
                </table>
            </header>

            <div class="office">
                <strong>{{ $issuerName }}</strong><br>
                Authorized Community Office Bearer
                @if($issuerMobile)<br>Mobile: {{ $issuerMobile }}@endif
            </div>

            <table class="meta">
                <tr>
                    <td>Letter No.: <strong>{{ $letterNumber }}</strong></td>
                    <td>Date: <strong>{{ $issuedAt->format('d M Y') }}</strong></td>
                </tr>
            </table>

            <div class="ribbon">
                <img class="hindi-title" src="{{ $hindiTitleDataUri }}" alt="Appointment letter">
                <div class="ribbon-label">LETTER OF APPOINTMENT</div>
            </div>

            <section class="content">
                <table class="fields">
                    <tr><td>Name</td><td class="member">{{ $memberName }}</td></tr>
                    <tr><td>Address</td><td>{{ $memberAddress }}</td></tr>
                    <tr><td>Designation</td><td><span class="role">{{ $roleTitle }}</span>@if($district) · {{ $district }}@endif</td></tr>
                    <tr><td>Term</td><td>As per community rules</td></tr>
                    @if($memberId)
                        <tr><td>Member ID</td><td>{{ $memberId }}</td></tr>
                    @endif
                </table>

                <p class="body-copy">
                    Dear Member,<br>
                    You are hereby appointed to the above responsibility by {{ $community->name }}. We trust that you will uphold the dignity of this role and work with integrity, discipline and unity for the welfare of the community.
                </p>
                <p class="body-copy">
                    During your term, please support community activities, coordinate with the leadership team and protect the reputation and values of the organisation. This appointment is subject to the community rules and may be reviewed by the authorised community administration.
                </p>
                <div class="closing">{{ $community->name }} wishes you a successful and meaningful term of service.</div>
            </section>

            <footer class="certificate-footer">
                <table class="footer-table">
                    <tr>
                        <td class="qr">
                            <img class="qr-code" src="{{ $qrDataUri }}" alt="Certificate verification QR code">
                            <div class="qr-note">Scan to verify certificate status and PDF integrity</div>
                        </td>
                        <td class="signature-cell">
                            <div class="signature">
                                <span class="issuer-name">{{ $issuerName }}</span><br>
                                Authorized Community Office Bearer<br>
                                {{ $community->name }}
                            </div>
                        </td>
                    </tr>
                </table>
            </footer>
        </div>
    </main>
</body>
</html>
