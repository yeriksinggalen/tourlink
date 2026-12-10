@extends('layouts.app')

@section('title', 'Kinerja, Keberlanjutan & CHSE')
@section('page-title', 'Modules 8, 9 & 11 — Kinerja, Keberlanjutan (TBL) & CHSE')
@section('page-subtitle', 'Partnership Performance Index, Triple Bottom Line (People, Planet, Profit) & Evaluasi Internal CHSE')

@section('content')
<ul class="nav nav-pills mb-4 gap-2">
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'performance' ? 'active' : 'bg-white border' }}" href="{{ route('assessments.index', ['tab' => 'performance']) }}">
            <i class="bi bi-graph-up-arrow me-1"></i> Module 8: Kinerja Kemitraan
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'sustainability' ? 'active' : 'bg-white border' }}" href="{{ route('assessments.index', ['tab' => 'sustainability']) }}">
            <i class="bi bi-globe2 me-1"></i> Module 9: Sustainability (TBL)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'chse' ? 'active' : 'bg-white border' }}" href="{{ route('assessments.index', ['tab' => 'chse']) }}">
            <i class="bi bi-heart-pulse me-1"></i> Module 11: CHSE &amp; Shared Value
        </a>
    </li>
</ul>

@if($tab === 'chse')
    <div class="tl-photo-card mb-4">
        <div class="row g-0 align-items-center">
            <div class="col-md-4">
                <img src="{{ asset('images/arunika/homestay-arunika.jpg') }}" alt="Standar CHSE Homestay Arunika" class="w-100 h-100" style="min-height:140px; max-height:180px; object-fit:cover;">
            </div>
            <div class="col-md-8 p-3">
                <span class="badge bg-warning text-dark mb-1">Simulasi Evaluasi Internal CHSE</span>
                <h6 class="fw-bold mb-1">Cleanliness, Health, Safety, Environmental Sustainability &amp; Local Supply Chain</h6>
                <p class="small text-muted mb-0">
                    Penilaian CHSE dan Shared Value pada aplikasi TourLink merupakan <strong>simulasi evaluasi internal</strong> untuk pembelajaran PAR 207 dan pembinaan mitra destinasi, dan <strong>tidak boleh diklaim sebagai sertifikasi resmi</strong>.
                </p>
            </div>
        </div>
    </div>
@elseif($tab === 'sustainability')
    <div class="tl-photo-card mb-4">
        <div class="row g-0 align-items-center">
            <div class="col-md-4">
                <img src="{{ asset('images/arunika/mangrove-teluk.jpg') }}" alt="Keberlanjutan Mangrove Arunika" class="w-100 h-100" style="min-height:140px; max-height:180px; object-fit:cover;">
            </div>
            <div class="col-md-8 p-3">
                <span class="badge bg-success mb-1">Pendekatan Triple Bottom Line (TBL)</span>
                <h6 class="fw-bold mb-1">Keseimbangan People, Planet &amp; Profit Destinasi Pesisir Arunika</h6>
                <p class="small text-muted mb-0">Mengukur keterlibatan masyarakat lokal, konservasi terumbu karang dan mangrove, serta perputaran ekonomi destinasi secara terpadu.</p>
            </div>
        </div>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="tl-kpi-card p-3">
            <div class="text-muted small">Partnership Performance Index</div>
            <h3 class="fw-bold mb-0 text-primary">{{ $summary['kpi_index'] }}</h3>
            <small class="text-muted">Skala 0–100 (Output, Partisipasi, Koordinasi, Trust)</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="tl-kpi-card p-3">
            <div class="text-muted small">Sustainability Index (TBL)</div>
            <h3 class="fw-bold mb-0 text-success">{{ $summary['sustainability_index'] }}</h3>
            <small class="text-muted">People {{ $summary['tbl']['people'] }} • Planet {{ $summary['tbl']['planet'] }} • Profit {{ $summary['tbl']['profit'] }}</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="tl-kpi-card p-3">
            <div class="text-muted small">Shared Value &amp; CHSE Index</div>
            <h3 class="fw-bold mb-0 text-info">{{ $summary['shared_value_index'] }}</h3>
            <small class="text-muted">Simulasi Evaluasi Internal CHSE + Rantai Pasok</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="tl-kpi-card p-3">
            <div class="text-muted small">Total Evaluasi Tercatat</div>
            <h3 class="fw-bold mb-0">{{ $assessments->count() }}</h3>
            <small class="text-muted">{{ $assessments->where('status', 'verified')->count() }} telah diverifikasi</small>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="tl-card p-3 h-100">
            <h6 class="fw-bold mb-2">
                @if($tab === 'sustainability')
                    Grafik Triple Bottom Line (People, Planet, Profit)
                @elseif($tab === 'chse')
                    Grafik Evaluasi Internal CHSE &amp; Local Supply Chain
                @else
                    Perbandingan Indeks Evaluasi Kemitraan
                @endif
            </h6>
            <canvas id="assessmentChart" height="220"></canvas>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="tl-card p-3 h-100">
            <h6 class="fw-bold mb-2"><i class="bi bi-clipboard-check text-primary me-1"></i> Input Evaluasi Indikator Baru</h6>
            <form method="POST" action="{{ route('assessments.store') }}" enctype="multipart/form-data" class="row g-2">
                @csrf
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Program</label>
                    <select name="program_id" class="form-select form-select-sm" required>
                        @foreach($programs as $pr)
                            <option value="{{ $pr->id }}">{{ $pr->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Stakeholder Dinilai</label>
                    <select name="stakeholder_id" class="form-select form-select-sm" required>
                        @foreach($stakeholders as $s)
                            <option value="{{ $s->id }}" @selected(auth()->user()->stakeholder_id === $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Jenis</label>
                    <select name="assessment_type" class="form-select form-select-sm" required>
                        <option value="KPI" @selected($tab === 'performance')>KPI</option>
                        <option value="TBL" @selected($tab === 'sustainability')>TBL</option>
                        <option value="CHSE" @selected($tab === 'chse')>CHSE</option>
                        <option value="COMPREHENSIVE">Semua</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Periode</label>
                    <input type="text" name="period" value="2026-Q4" class="form-control form-control-sm" required>
                </div>

                <div class="col-12" style="max-height:220px; overflow-y:auto;">
                    <table class="table table-sm table-bordered small mb-0">
                        <thead class="table-light">
                            <tr><th>Grup / Dimensi</th><th>Indikator (Target)</th><th>Nilai Observasi</th><th>Skor (0–100)</th></tr>
                        </thead>
                        <tbody>
                            @foreach($indicators as $ind)
                                <tr>
                                    <td><span class="badge bg-light text-dark border">{{ $ind->module_group }}</span> {{ $ind->dimension }}</td>
                                    <td>{{ $ind->name }} <small class="text-muted">({{ $ind->target }} {{ $ind->unit }})</small></td>
                                    <td><input type="number" step="0.01" name="scores[{{ $ind->id }}][observed_value]" value="{{ (float) $ind->target }}" class="form-control form-control-sm"></td>
                                    <td><input type="number" step="0.01" min="0" max="100" name="scores[{{ $ind->id }}][normalized_score]" value="80" class="form-control form-control-sm"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="col-md-5">
                    <input type="text" name="summary_notes" class="form-control form-control-sm" placeholder="Catatan tindak lanjut / evaluasi...">
                </div>
                <div class="col-md-4">
                    <input type="file" name="evidence_file" class="form-control form-control-sm" title="Bukti Evaluasi (PDF/Gambar)">
                </div>
                <div class="col-md-3">
                    <button class="btn btn-sm btn-primary w-100">Simpan Evaluasi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="tl-card p-3">
    <h6 class="fw-bold mb-3">Riwayat Evaluasi Kinerja, TBL &amp; CHSE</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Periode &amp; Jenis</th>
                    <th>Program</th>
                    <th>Stakeholder</th>
                    <th>Penilai</th>
                    <th>Indeks Terbobot</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($assessments as $ass)
                    <tr>
                        <td><strong>{{ $ass->period }}</strong> <span class="badge bg-info text-dark">{{ $ass->assessment_type }}</span></td>
                        <td>{{ $ass->program?->title }}</td>
                        <td>{{ $ass->stakeholder?->name }}</td>
                        <td>{{ $ass->assessor?->name }}</td>
                        <td><strong>{{ $ass->weighted_index }}</strong> / 100</td>
                        <td><span class="badge badge-soft-{{ $ass->status === 'verified' ? 'success' : 'warning' }}">{{ ucfirst($ass->status) }}</span></td>
                        <td>
                            @if($ass->status !== 'verified')
                                @can('verify', $ass)
                                    <form method="POST" action="{{ route('assessments.verify', $ass) }}">
                                        @csrf
                                        <button class="btn btn-xs btn-success py-0 px-2">Verifikasi</button>
                                    </form>
                                @endcan
                            @else
                                <span class="text-muted">Terverifikasi</span>
                            @endif
                        </td>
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
    const tab = @json($tab);
    let labels, data, label;

    if (tab === 'sustainability') {
        labels = ['People (Sosial)', 'Planet (Lingkungan)', 'Profit (Ekonomi Lokal)'];
        data = [{{ $summary['tbl']['people'] }}, {{ $summary['tbl']['planet'] }}, {{ $summary['tbl']['profit'] }}];
        label = 'Skor Triple Bottom Line';
    } else if (tab === 'chse') {
        labels = ['Cleanliness', 'Health', 'Safety', 'Environment', 'Local Supply Chain'];
        data = [{{ $summary['chse']['cleanliness'] }}, {{ $summary['chse']['health'] }}, {{ $summary['chse']['safety'] }}, {{ $summary['chse']['environment'] }}, {{ $summary['chse']['localsupply'] }}];
        label = 'Skor Simulasi CHSE & Shared Value';
    } else {
        labels = ['KPI Kemitraan', 'TBL Sustainability', 'Tata Kelola', 'CHSE & Shared Value'];
        data = [{{ $summary['kpi_index'] }}, {{ $summary['sustainability_index'] }}, {{ $summary['governance_index'] }}, {{ $summary['shared_value_index'] }}];
        label = 'Skor Indeks Kinerja Destinasi';
    }

    new window.Chart(document.getElementById('assessmentChart'), {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label,
                data,
                backgroundColor: ['#0f2942', '#0d9488', '#16a34a', '#d97706', '#2563eb']
            }]
        },
        options: {
            responsive: true,
            scales: { y: { min: 0, max: 100 } },
            plugins: { legend: { display: false } }
        }
    });
});
</script>
@endpush
