@extends('layouts.app')

@section('title', 'Kebijakan & Tata Kelola')
@section('page-title', 'Module 10 — Policy, Governance & Network Resilience')
@section('page-subtitle', 'Dokumentasi kebijakan, Policy Gap Analysis, Governance/Accountability/Adaptive & Network Resilience')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="tl-kpi-card p-3">
            <div class="text-muted small">Governance Score</div>
            <h4 class="fw-bold mb-0">{{ $avgGov['governance'] }}/100</h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="tl-kpi-card p-3">
            <div class="text-muted small">Accountability Score</div>
            <h4 class="fw-bold mb-0">{{ $avgGov['accountability'] }}/100</h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="tl-kpi-card p-3">
            <div class="text-muted small">Adaptive Governance</div>
            <h4 class="fw-bold mb-0">{{ $avgGov['adaptive'] }}/100</h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="tl-kpi-card p-3">
            <div class="text-muted small">Network Resilience</div>
            <h4 class="fw-bold mb-0 text-success">{{ $avgGov['resilience'] }}/100</h4>
            <small class="text-muted">Density: {{ number_format($network['network_density'], 3) }}</small>
        </div>
    </div>
</div>

@can('create', App\Models\Policy::class)
<div class="tl-card p-3 mb-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-bank text-primary me-1"></i> Tambah Kebijakan / Regulasi Destinasi</h6>
    <form method="POST" action="{{ route('policies.store') }}" enctype="multipart/form-data" class="row g-2">
        @csrf
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Judul Kebijakan / Regulasi</label>
            <input type="text" name="title" class="form-control form-control-sm" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Nomor Referensi</label>
            <input type="text" name="reference" class="form-control form-control-sm" placeholder="PERBUP-..." required>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Pemilik Kebijakan</label>
            <select name="owner_id" class="form-select form-select-sm" required>
                @foreach($owners as $o)
                    <option value="{{ $o->id }}">{{ $o->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Kategori &amp; Tanggal Berlaku</label>
            <div class="d-flex gap-1">
                <select name="category" class="form-select form-select-sm">
                    <option value="regulation">Regulasi</option>
                    <option value="chse_standard">Standar CHSE</option>
                    <option value="budget_policy">Kebijakan Anggaran</option>
                    <option value="zoning">Zonasi</option>
                    <option value="guideline">Pedoman</option>
                </select>
                <input type="date" name="effective_at" value="{{ now()->format('Y-m-d') }}" class="form-control form-control-sm" required>
            </div>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Ringkasan Kebijakan</label>
            <textarea name="summary" rows="2" class="form-control form-control-sm" required></textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Policy Gap Analysis</label>
            <textarea name="gap_analysis" rows="2" class="form-control form-control-sm"></textarea>
        </div>
        <div class="col-md-2"><label class="form-label small">Governance</label><input type="number" name="governance_score" value="80" min="0" max="100" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">Accountability</label><input type="number" name="accountability_score" value="80" min="0" max="100" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">Adaptive</label><input type="number" name="adaptive_score" value="75" min="0" max="100" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">Resilience</label><input type="number" name="resilience_score" value="78" min="0" max="100" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">Implementasi</label>
            <select name="implementation_status" class="form-select form-select-sm">
                <option value="planned">Direncanakan</option>
                <option value="in_progress" selected>Berjalan</option>
                <option value="implemented">Terimplementasi</option>
                <option value="needs_review">Perlu Tinjauan</option>
            </select>
        </div>
        <div class="col-md-2"><label class="form-label small">Dokumen (PDF)</label><input type="file" name="document_file" class="form-control form-control-sm"></div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-sm btn-primary w-100">Simpan Kebijakan</button></div>
    </form>
</div>
@endcan

<div class="tl-card p-3">
    <h6 class="fw-bold mb-3">Daftar Kebijakan, Evaluasi Implementasi &amp; Gap Analysis</h6>
    @foreach($policies as $pol)
        <div class="border rounded-3 p-3 mb-3">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                    <span class="badge bg-dark me-1">{{ $pol->reference }}</span>
                    <span class="badge bg-info text-dark me-1">{{ $pol->category }}</span>
                    <strong class="fs-6">{{ $pol->title }}</strong>
                    <div class="small text-muted">Pemilik: {{ $pol->owner?->name }} • Berlaku: {{ $pol->effective_at->format('d M Y') }}</div>
                </div>
                <div>
                    <span class="badge badge-soft-primary">Gov Avg: {{ $pol->average_governance_score }}</span>
                    <span class="badge bg-secondary">{{ $pol->implementation_status }}</span>
                    @if($pol->document_path)
                        <a href="{{ asset('storage/' . $pol->document_path) }}" target="_blank" class="btn btn-xs btn-outline-danger py-0 ms-1">
                            <i class="bi bi-file-earmark-pdf"></i> PDF
                        </a>
                    @endif
                </div>
            </div>
            <p class="small mt-2 mb-1">{{ $pol->summary }}</p>
            <div class="small text-danger mb-2"><strong>Policy Gap Analysis:</strong> {{ $pol->gap_analysis ?: 'Belum ada gap tercatat.' }}</div>

            @can('update', $pol)
                <form method="POST" action="{{ route('policies.update', $pol) }}" class="row g-2 pt-2 border-top align-items-end">
                    @csrf @method('PUT')
                    <input type="hidden" name="status" value="{{ $pol->status }}">
                    <div class="col-md-2">
                        <label class="form-label small">Implementasi</label>
                        <select name="implementation_status" class="form-select form-select-sm">
                            @foreach(['planned','in_progress','implemented','needs_review'] as $is)
                                <option value="{{ $is }}" @selected($pol->implementation_status === $is)>{{ $is }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Gap Analysis</label>
                        <input type="text" name="gap_analysis" value="{{ $pol->gap_analysis }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-1"><label class="form-label small">Gov</label><input type="number" name="governance_score" value="{{ $pol->governance_score }}" class="form-control form-control-sm"></div>
                    <div class="col-md-1"><label class="form-label small">Acc</label><input type="number" name="accountability_score" value="{{ $pol->accountability_score }}" class="form-control form-control-sm"></div>
                    <div class="col-md-1"><label class="form-label small">Adp</label><input type="number" name="adaptive_score" value="{{ $pol->adaptive_score }}" class="form-control form-control-sm"></div>
                    <div class="col-md-1"><label class="form-label small">Res</label><input type="number" name="resilience_score" value="{{ $pol->resilience_score }}" class="form-control form-control-sm"></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-primary w-100">Update Evaluasi</button></div>
                </form>
            @endcan
        </div>
    @endforeach
</div>
@endsection
