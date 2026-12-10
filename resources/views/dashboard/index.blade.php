@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard ' . ($user->role?->name ?? 'Pengguna'))
@section('page-subtitle', 'Ringkasan MIS & DSS Jejaring Destinasi Pesisir Arunika')

@section('content')
<div class="tl-hero-banner mb-4 shadow-sm" style="background-image: url('{{ asset('images/arunika/hero-arunika.jpg') }}');">
    <div class="tl-hero-overlay p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
        <div>
            <span class="badge bg-warning text-dark mb-2">{{ $user->role?->name }}</span>
            <h4 class="fw-bold mb-1">Selamat datang, {{ $user->name }}</h4>
            <p class="small text-white-50 mb-0">
                Jejaring Destinasi Pesisir Arunika
                @if($user->stakeholder)
                    • Organisasi: <strong class="text-white">{{ $user->stakeholder->name }}</strong>
                @endif
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('create', App\Models\Partnership::class)
                <a href="{{ route('partnerships.create') }}" class="btn btn-sm btn-light fw-semibold"><i class="bi bi-plus-circle me-1"></i> Ajukan Kemitraan</a>
            @endcan
            <a href="{{ route('network.index') }}" class="btn btn-sm btn-outline-light"><i class="bi bi-diagram-3 me-1"></i> Peta Jejaring</a>
            <a href="{{ route('documents.index') }}" class="btn btn-sm btn-outline-light"><i class="bi bi-folder2-open me-1"></i> Arsip &amp; Poster</a>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="tl-kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small">Mitra &amp; Kemitraan</div>
                    <h4 class="fw-bold mb-0">{{ $stats['partnerships_active'] }} Aktif</h4>
                    <small class="text-success">{{ $stats['stakeholders_verified'] }} stakeholder terverifikasi</small>
                </div>
                <span class="tl-kpi-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-people-fill"></i></span>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="tl-kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small">Network Density</div>
                    <h4 class="fw-bold mb-0">{{ number_format($network['network_density'], 3) }}</h4>
                    <small class="text-info">{{ $network['edge_count'] }} relasi jejaring aktif</small>
                </div>
                <span class="tl-kpi-icon bg-info bg-opacity-10 text-info"><i class="bi bi-diagram-3-fill"></i></span>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="tl-kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small">Keberlanjutan &amp; CHSE</div>
                    <h4 class="fw-bold mb-0">{{ $summary['sustainability_index'] }} / {{ $summary['shared_value_index'] }}</h4>
                    <small class="text-muted">Indeks TBL / Simulasi CHSE</small>
                </div>
                <span class="tl-kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-leaf-fill"></i></span>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="tl-kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small">Serapan &amp; Risiko</div>
                    <h4 class="fw-bold mb-0">{{ $summary['realization_pct'] }}%</h4>
                    <small class="text-danger">{{ $summary['risk_counts']['high'] }} risiko tinggi dipantau</small>
                </div>
                <span class="tl-kpi-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-shield-exclamation"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="mb-4">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="fw-bold mb-0"><i class="bi bi-camera text-primary me-1"></i> Program Unggulan &amp; Dokumentasi Lapangan Arunika</h6>
        <a href="{{ route('programs.index') }}" class="small text-decoration-none">Lihat semua program <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-3">
        @foreach($programs->take(3) as $pr)
            @php $pct = $pr->average_progress; @endphp
            <div class="col-md-4">
                <div class="tl-photo-card h-100 d-flex flex-column">
                    <img src="{{ asset($pr->cover_image_path ?: 'images/arunika/hero-arunika.jpg') }}" alt="{{ $pr->title }}" class="tl-photo-thumb">
                    <div class="p-3 flex-grow-1 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge badge-soft-info">{{ $pr->lead?->type_label ?? 'Program' }}</span>
                                <span class="small fw-bold text-success">{{ $pct }}%</span>
                            </div>
                            <h6 class="fw-bold mb-1 lh-sm">{{ $pr->title }}</h6>
                            <div class="progress mb-2" style="height:6px;"><div class="progress-bar bg-success" style="width:{{ $pct }}%"></div></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <a href="{{ route('programs.show', $pr) }}" class="btn btn-sm btn-outline-primary py-0">Kelola</a>
                            @if($pr->poster_path)
                                <a href="{{ asset('storage/' . $pr->poster_path) }}" target="_blank" class="btn btn-sm btn-outline-secondary py-0">
                                    <i class="bi bi-image me-1"></i> Poster
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="tl-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold mb-0">Alokasi, Realisasi &amp; Manfaat Ekonomi (Juta Rp)</h6>
                <a href="{{ route('resources.index') }}" class="small text-decoration-none">Detail Pemerataan <i class="bi bi-arrow-right"></i></a>
            </div>
            <canvas id="budgetChart" height="140"></canvas>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="tl-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold mb-0">Radar Kinerja, TBL, Tata Kelola &amp; CHSE</h6>
                <a href="{{ route('assessments.index') }}" class="small text-decoration-none">Evaluasi <i class="bi bi-arrow-right"></i></a>
            </div>
            <canvas id="indexRadarChart" height="180"></canvas>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="tl-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Proposal dalam Verifikasi / Persetujuan</h6>
                <a href="{{ route('partnerships.index') }}" class="btn btn-sm btn-outline-primary py-0">Semua Kemitraan</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover small mb-0">
                    <thead class="table-light">
                        <tr><th>Judul</th><th>Pengusul</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse($pendingPartnerships as $p)
                            <tr>
                                <td class="fw-semibold">{{ $p->title }}</td>
                                <td>{{ $p->proposer?->name }}</td>
                                <td><span class="badge badge-soft-{{ $p->status_badge }}">{{ $p->status_label }}</span></td>
                                <td><a href="{{ route('partnerships.show', $p) }}" class="btn btn-sm btn-outline-secondary py-0">Tinjau</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center py-3">Tidak ada proposal tertunda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="tl-card p-3 mb-3">
            <h6 class="fw-bold mb-2"><i class="bi bi-bell text-warning me-1"></i> Notifikasi Internal</h6>
            @forelse($notifications as $notif)
                <div class="border-bottom py-2 small d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-semibold">{{ $notif->title }}</div>
                        <div class="text-muted">{{ $notif->message }}</div>
                    </div>
                    <form method="POST" action="{{ route('notifications.read', $notif) }}">
                        @csrf
                        <button class="btn btn-sm btn-link p-0 text-decoration-none">Buka</button>
                    </form>
                </div>
            @empty
                <div class="text-muted small">Belum ada notifikasi baru.</div>
            @endforelse
        </div>

        <div class="tl-card p-3">
            <h6 class="fw-bold mb-2"><i class="bi bi-list-check text-success me-1"></i> Action Items Prioritas</h6>
            @forelse($myActionItems as $item)
                <div class="border-bottom py-2 small">
                    <div class="fw-semibold">{{ $item->description }}</div>
                    <div class="text-muted">{{ $item->owner?->name }} • {{ $item->due_at->format('d M Y') }}</div>
                </div>
            @empty
                <div class="text-muted small">Belum ada action item.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const benefitRows = @json($summary['benefit_distribution']['rows']);
    new window.Chart(document.getElementById('budgetChart'), {
        type: 'bar',
        data: {
            labels: benefitRows.map(r => r.stakeholder_name.split(' ').slice(0, 3).join(' ')),
            datasets: [
                { label: 'Alokasi (Juta Rp)', data: benefitRows.map(r => (r.allocated / 1000000).toFixed(1)), backgroundColor: 'rgba(15, 41, 66, 0.8)' },
                { label: 'Realisasi (Juta Rp)', data: benefitRows.map(r => (r.realized / 1000000).toFixed(1)), backgroundColor: 'rgba(13, 148, 136, 0.85)' },
                { label: 'Manfaat (Juta Rp)', data: benefitRows.map(r => (r.benefit / 1000000).toFixed(1)), backgroundColor: 'rgba(217, 119, 6, 0.85)' }
            ]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }
    });

    new window.Chart(document.getElementById('indexRadarChart'), {
        type: 'radar',
        data: {
            labels: ['KPI', 'People', 'Planet', 'Profit', 'Governance', 'CHSE'],
            datasets: [{
                label: 'Skor Arunika',
                data: [{{ $summary['kpi_index'] }}, {{ $summary['tbl']['people'] }}, {{ $summary['tbl']['planet'] }}, {{ $summary['tbl']['profit'] }}, {{ $summary['governance_index'] }}, {{ $summary['shared_value_index'] }}],
                backgroundColor: 'rgba(13, 148, 136, 0.22)',
                borderColor: '#0d9488',
                pointBackgroundColor: '#0f2942'
            }]
        },
        options: { responsive: true, scales: { r: { min: 0, max: 100 } }, plugins: { legend: { display: false } } }
    });
});
</script>
@endpush
