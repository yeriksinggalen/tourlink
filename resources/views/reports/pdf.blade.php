<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan TourLink - {{ strtoupper($type) }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        h1 { font-size: 16px; color: #0f2942; margin-bottom: 2px; }
        h2 { font-size: 13px; color: #0d9488; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; margin-top: 16px; }
        .meta { font-size: 10px; color: #64748b; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
        th { background-color: #f1f5f9; font-weight: bold; }
        .note { background: #fef3c7; border: 1px solid #f59e0b; padding: 6px 8px; font-size: 10px; margin-top: 10px; }
    </style>
</head>
<body>
    <h1>TourLink — Laporan Strategis Destinasi Pesisir Arunika</h1>
    <div class="meta">Jenis Laporan: {{ strtoupper($type) }} | Dicetak pada: {{ now()->format('d M Y H:i') }} | Mata Kuliah PAR 207</div>

    <h2>1. Ringkasan Eksekutif Jejaring &amp; Indeks Kinerja</h2>
    <table>
        <tr>
            <th>Network Density</th>
            <th>KPI Index</th>
            <th>Sustainability (TBL)</th>
            <th>CHSE &amp; Shared Value</th>
            <th>Governance Avg</th>
            <th>Gini Manfaat</th>
        </tr>
        <tr>
            <td>{{ number_format($network['network_density'], 4) }}</td>
            <td>{{ $summary['kpi_index'] }} / 100</td>
            <td>{{ $summary['sustainability_index'] }} / 100</td>
            <td>{{ $summary['shared_value_index'] }} / 100</td>
            <td>{{ $summary['governance_index'] }} / 100</td>
            <td>{{ $summary['benefit_distribution']['gini_index'] }} ({{ $summary['benefit_distribution']['equity_status'] }})</td>
        </tr>
    </table>

    <h2>2. Daftar Kemitraan &amp; Status</h2>
    <table>
        <thead>
            <tr><th>Judul Kemitraan</th><th>Pengusul</th><th>Status</th><th>Periode</th></tr>
        </thead>
        <tbody>
            @foreach($partnerships as $p)
                <tr>
                    <td>{{ $p->title }}</td>
                    <td>{{ $p->proposer?->name }}</td>
                    <td>{{ $p->status_label }}</td>
                    <td>{{ optional($p->starts_at)->format('d/m/Y') }} - {{ optional($p->ends_at)->format('d/m/Y') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>3. Prioritas DSS Weighted Sum Model (WSM)</h2>
    <table>
        <thead>
            <tr><th>Alternatif / Program</th><th>Skor WSM</th><th>Kategori Prioritas</th></tr>
        </thead>
        <tbody>
            @foreach($dssEvaluations as $d)
                <tr>
                    <td>{{ $d->title }}</td>
                    <td>{{ $d->wsm_score }}</td>
                    <td>{{ $d->priority_label }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>4. Keputusan Readiness Gate &amp; Tindak Lanjut</h2>
    <table>
        <thead>
            <tr><th>Program</th><th>Readiness Score</th><th>Keputusan</th><th>Rasional</th></tr>
        </thead>
        <tbody>
            @foreach($decisions as $dec)
                <tr>
                    <td>{{ $dec->program?->title }}</td>
                    <td>{{ $dec->readiness_score }}</td>
                    <td>{{ $dec->outcome_label }}</td>
                    <td>{{ $dec->rationale }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="note">
        <strong>Catatan Penting:</strong> Evaluasi CHSE dalam dokumen ini merupakan hasil simulasi evaluasi internal pada sistem TourLink dan tidak menggantikan sertifikasi resmi pemerintah/lembaga terkait.
    </div>
</body>
</html>
