<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.5; }
        .kop { border-bottom: 3px double #0f2942; padding-bottom: 8px; margin-bottom: 14px; text-align: center; }
        .kop h1 { font-size: 14px; margin: 0; color: #0f2942; text-transform: uppercase; }
        .kop p { font-size: 10px; margin: 2px 0 0; color: #475569; }
        .doc-title { text-align: center; margin: 14px 0; }
        .doc-title h2 { font-size: 13px; margin: 0; text-decoration: underline; color: #0f2942; }
        .doc-title .num { font-size: 10px; color: #0d9488; font-weight: bold; margin-top: 3px; }
        .section { margin-top: 12px; }
        .section h3 { font-size: 11px; color: #0f2942; border-left: 3px solid #0d9488; padding-left: 6px; margin-bottom: 5px; }
        table { width: 100%; border-collapse: collapse; margin: 8px 0; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; font-size: 10px; text-align: left; }
        th { background-color: #f1f5f9; }
        .sig-grid { width: 100%; margin-top: 24px; border: none; }
        .sig-grid td { border: none; width: 50%; text-align: center; vertical-align: top; padding-top: 10px; }
        .sig-space { height: 50px; }
        .footer-note { margin-top: 18px; font-size: 9px; color: #64748b; border-top: 1px dashed #cbd5e1; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="kop">
        <h1>Jejaring Destinasi Wisata Pesisir Arunika</h1>
        <p>Sekretariat Bersama DMO Arunika Coastal Forum &amp; Dinas Pariwisata Kab. Pesisir Arunika</p>
        <p>Arunika Tourism Hub, Jl. Pantai Timur Km 3 • Dokumen Simulasi Pembelajaran PAR 207</p>
    </div>

    <div class="doc-title">
        <h2>{{ $heading }}</h2>
        @if(!empty($docNumber))
            <div class="num">Nomor: {{ $docNumber }}</div>
        @endif
    </div>

    @foreach($sections as $sec)
        <div class="section">
            <h3>{{ $sec['title'] }}</h3>
            @if(!empty($sec['body']))
                <p style="margin: 4px 0;">{!! nl2br(e($sec['body'])) !!}</p>
            @endif
            @if(!empty($sec['table']))
                <table>
                    <thead>
                        <tr>
                            @foreach($sec['table']['headers'] as $h)
                                <th>{{ $h }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sec['table']['rows'] as $row)
                            <tr>
                                @foreach($row as $cell)
                                    <td>{{ $cell }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endforeach

    @if(!empty($signers))
        <table class="sig-grid">
            <tr>
                @foreach(array_slice($signers, 0, 2) as $signer)
                    <td>
                        <div><strong>{{ $signer['role'] }}</strong></div>
                        <div class="sig-space"></div>
                        <div><u>{{ $signer['name'] }}</u></div>
                        <div style="font-size:9px; color:#64748b;">{{ $signer['org'] }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    <div class="footer-note">
        Dokumen ini dikelola melalui TourLink MIS &amp; DSS (Pesisir Arunika). Tanggal dokumen: {{ $dateLabel }}.
    </div>
</body>
</html>
