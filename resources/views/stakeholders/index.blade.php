@extends('layouts.app')

@section('title', 'Stakeholder Management')
@section('page-title', 'Module 1 — Stakeholder Management')
@section('page-subtitle', 'Registrasi, klasifikasi, verifikasi, kapasitas & Power-Interest Matrix')

@section('content')
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="tl-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold mb-0"><i class="bi bi-grid-3x3-gap text-primary me-1"></i> Power-Interest Matrix (Pesisir Arunika)</h6>
                <span class="badge bg-light text-dark border">Garis batas: 50 / 50</span>
            </div>
            <canvas id="powerInterestChart" height="190"></canvas>
            <div class="row text-center small mt-2 g-1">
                <div class="col-6"><span class="badge badge-soft-danger w-100">Kanan Atas: Kelola Erat (Pemain Kunci)</span></div>
                <div class="col-6"><span class="badge badge-soft-warning w-100">Kiri Atas: Jaga Kepuasan</span></div>
                <div class="col-6"><span class="badge badge-soft-info w-100">Kanan Bawah: Beri Informasi Rutin</span></div>
                <div class="col-6"><span class="badge badge-soft-secondary w-100">Kiri Bawah: Pantau Berkala</span></div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="tl-card p-3 h-100 d-flex flex-column justify-content-between">
            <div>
                <h6 class="fw-bold mb-2">Filter &amp; Aksi Stakeholder</h6>
                <form method="GET" action="{{ route('stakeholders.index') }}" class="row g-2 mb-3">
                    <div class="col-12">
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari nama atau alamat stakeholder...">
                    </div>
                    <div class="col-6">
                        <select name="type" class="form-select form-select-sm">
                            <option value="">Semua Tipe</option>
                            @foreach(['pemda'=>'Pemda','dmo'=>'DMO','pokdarwis'=>'Pokdarwis','umkm'=>'UMKM Wisata','operator_tur'=>'Operator Tur','homestay'=>'Homestay'] as $k=>$v)
                                <option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">Semua Status</option>
                            @foreach(['verified'=>'Terverifikasi','pending'=>'Pending','suspended'=>'Ditangguhkan'] as $k=>$v)
                                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 d-flex gap-2">
                        <button class="btn btn-sm btn-primary flex-grow-1"><i class="bi bi-search me-1"></i> Terapkan</button>
                        <a href="{{ route('stakeholders.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>

            <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                @can('create', App\Models\Stakeholder::class)
                    <a href="{{ route('stakeholders.create') }}" class="btn btn-sm btn-success"><i class="bi bi-plus-lg me-1"></i> Registrasi Stakeholder</a>
                @endcan
                <a href="{{ route('reports.excel', 'stakeholders') }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Export Excel</a>
            </div>
        </div>
    </div>
</div>

<div class="tl-card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-2">
            <thead class="table-light">
                <tr>
                    <th>Organisasi</th>
                    <th>Tipe &amp; Klasifikasi</th>
                    <th>Kapasitas</th>
                    <th>Power / Interest</th>
                    <th>Kuadran P-I</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($stakeholders as $s)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="{{ asset($s->image_path ?: 'images/arunika/hero-arunika.jpg') }}" alt="{{ $s->name }}" class="tl-avatar-img">
                                <div>
                                    <div class="fw-bold">{{ $s->name }}</div>
                                    <div class="text-muted">{{ $s->contact }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $s->type_label }}</span>
                            <div class="text-muted">{{ ucfirst($s->classification) }}</div>
                        </td>
                        <td><span class="fw-semibold">{{ $s->capacity_score }}</span>/100</td>
                        <td>P: <strong>{{ $s->power_score }}</strong> | I: <strong>{{ $s->interest_score }}</strong></td>
                        <td><span class="badge badge-soft-info">{{ $s->power_interest_quadrant }}</span></td>
                        <td>
                            <span class="badge badge-soft-{{ $s->status === 'verified' ? 'success' : ($s->status === 'pending' ? 'warning' : 'danger') }}">
                                {{ $s->status_label }}
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('stakeholders.show', $s) }}" class="btn btn-sm btn-outline-primary py-0">Detail</a>
                                @can('update', $s)
                                    <a href="{{ route('stakeholders.edit', $s) }}" class="btn btn-sm btn-outline-secondary py-0">Ubah</a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $stakeholders->links() }}
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const raw = @json($allStakeholders);
    const colors = {
        pemda: '#dc2626',
        dmo: '#0d9488',
        pokdarwis: '#16a34a',
        umkm: '#d97706',
        operator_tur: '#2563eb',
        homestay: '#7c3aed',
        mitra_lain: '#64748b'
    };

    new window.Chart(document.getElementById('powerInterestChart'), {
        type: 'scatter',
        data: {
            datasets: [{
                label: 'Stakeholder Pesisir Arunika',
                data: raw.map(s => ({ x: s.interest_score, y: s.power_score, name: s.name, type: s.type })),
                pointRadius: 8,
                pointHoverRadius: 11,
                backgroundColor: raw.map(s => colors[s.type] || '#0f2942')
            }]
        },
        options: {
            responsive: true,
            scales: {
                x: { min: 0, max: 100, title: { display: true, text: 'Interest (Kepentingan)' } },
                y: { min: 0, max: 100, title: { display: true, text: 'Power (Pengaruh)' } }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.raw.name} (Interest: ${ctx.raw.x}, Power: ${ctx.raw.y})`
                    }
                },
                legend: { display: false }
            }
        }
    });
});
</script>
@endpush
