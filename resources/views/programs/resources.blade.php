@extends('layouts.app')

@section('title', 'Distribusi Sumber Daya & Manfaat')
@section('page-title', 'Module 6 — Resource & Benefit Distribution')
@section('page-subtitle', 'Kontribusi stakeholder, alokasi anggaran, realisasi & analisis kesenjangan pemerataan manfaat')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="tl-kpi-card p-3">
            <div class="text-muted small">Total Anggaran Dialokasikan</div>
            <h5 class="fw-bold mb-0">Rp {{ number_format($summary['total_allocated'], 0, ',', '.') }}</h5>
            <small class="text-muted">Diminta: Rp {{ number_format($summary['total_requested'], 0, ',', '.') }}</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="tl-kpi-card p-3">
            <div class="text-muted small">Total Realisasi Anggaran</div>
            <h5 class="fw-bold mb-0">Rp {{ number_format($summary['total_realized'], 0, ',', '.') }}</h5>
            <small class="text-primary">Serapan: {{ $summary['realization_pct'] }}%</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="tl-kpi-card p-3">
            <div class="text-muted small">Total Nilai Manfaat Ekonomi</div>
            <h5 class="fw-bold mb-0 text-success">Rp {{ number_format($summary['total_benefit'], 0, ',', '.') }}</h5>
            <small class="text-muted">Rata-rata/mitra: Rp {{ number_format($summary['benefit_distribution']['avg_benefit'], 0, ',', '.') }}</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="tl-kpi-card p-3">
            <div class="text-muted small">Indeks Kesenjangan (Gini Manfaat)</div>
            <h5 class="fw-bold mb-0">{{ $summary['benefit_distribution']['gini_index'] }}</h5>
            <span class="badge badge-soft-{{ $summary['benefit_distribution']['gini_index'] <= 0.25 ? 'success' : 'warning' }}">
                {{ $summary['benefit_distribution']['equity_status'] }}
            </span>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-12">
        <div class="tl-card p-3">
            <h6 class="fw-bold mb-2">Perbandingan Alokasi vs Realisasi vs Manfaat per Stakeholder</h6>
            <canvas id="benefitGapChart" height="100"></canvas>
        </div>
    </div>
</div>

<div class="tl-card p-3">
    <h6 class="fw-bold mb-3">Rincian Pemerataan Manfaat Ekonomi &amp; Sosial per Stakeholder</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Stakeholder</th>
                    <th>Kategori</th>
                    <th>Dialokasikan (Rp)</th>
                    <th>Realisasi (Rp)</th>
                    <th>Manfaat Diterima (Rp)</th>
                    <th>Rasio Manfaat / Alokasi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($summary['benefit_distribution']['rows'] as $row)
                    <tr>
                        <td class="fw-semibold">{{ $row['stakeholder_name'] }}</td>
                        <td>{{ $row['type_label'] }}</td>
                        <td>{{ number_format($row['allocated'], 0, ',', '.') }}</td>
                        <td>{{ number_format($row['realized'], 0, ',', '.') }}</td>
                        <td class="text-success fw-bold">{{ number_format($row['benefit'], 0, ',', '.') }}</td>
                        <td><span class="badge bg-info text-dark">{{ $row['ratio'] }}x</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const rows = @json($summary['benefit_distribution']['rows']);
    new window.Chart(document.getElementById('benefitGapChart'), {
        type: 'bar',
        data: {
            labels: rows.map(r => r.stakeholder_name),
            datasets: [
                { label: 'Dialokasikan (Juta Rp)', data: rows.map(r => (r.allocated / 1000000).toFixed(1)), backgroundColor: '#0f2942' },
                { label: 'Realisasi (Juta Rp)', data: rows.map(r => (r.realized / 1000000).toFixed(1)), backgroundColor: '#0d9488' },
                { label: 'Manfaat Diterima (Juta Rp)', data: rows.map(r => (r.benefit / 1000000).toFixed(1)), backgroundColor: '#d97706' }
            ]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });
});
</script>
@endpush
