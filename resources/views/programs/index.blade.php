@extends('layouts.app')

@section('title', 'Program Kolaborasi')
@section('page-title', 'Module 4 — Collaborative Program Management')
@section('page-subtitle', 'Perencanaan program, penanggung jawab, penjadwalan, alokasi sumber daya & evaluasi output/outcome')

@section('content')
<div class="row g-3 mb-4">
    @foreach($programs as $pr)
        @php
            $allocated = (float) $pr->allocations->sum('allocated_amount');
            $progress = $pr->average_progress;
        @endphp
        <div class="col-lg-4 col-md-6">
            <div class="tl-photo-card h-100 d-flex flex-column">
                <div class="position-relative">
                    <img src="{{ asset($pr->cover_image_path ?: 'images/arunika/hero-arunika.jpg') }}" alt="{{ $pr->title }}" class="tl-photo-thumb">
                    <span class="position-absolute top-0 end-0 m-2 badge bg-dark bg-opacity-75">{{ ucfirst($pr->status) }}</span>
                </div>
                <div class="p-3 flex-grow-1 d-flex flex-column justify-content-between">
                    <div>
                        <div class="small text-muted mb-1"><i class="bi bi-person-badge me-1"></i> {{ $pr->lead?->name }}</div>
                        <h6 class="fw-bold mb-2">{{ $pr->title }}</h6>
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Progres Pelaksanaan</span>
                            <strong class="text-success">{{ $progress }}%</strong>
                        </div>
                        <div class="progress mb-2" style="height:6px;"><div class="progress-bar bg-success" style="width:{{ $progress }}%"></div></div>
                        <div class="small text-muted">
                            Pagu: Rp {{ number_format((float) $pr->budget_limit, 0, ',', '.') }} • {{ $pr->risks->count() }} risiko
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3 pt-2 border-top">
                        <a href="{{ route('programs.show', $pr) }}" class="btn btn-sm btn-primary flex-grow-1">Kelola Program</a>
                        @if($pr->poster_path)
                            <a href="{{ asset('storage/' . $pr->poster_path) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Poster"><i class="bi bi-image"></i></a>
                        @endif
                        @if($pr->pks_path)
                            <a href="{{ asset('storage/' . $pr->pks_path) }}" target="_blank" class="btn btn-sm btn-outline-success" title="PKS"><i class="bi bi-file-earmark-text"></i></a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

@can('create', App\Models\Program::class)
<div class="tl-card p-3 mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="bi bi-plus-circle text-primary me-1"></i> Tambah Program Kolaborasi Baru</h6>
        <div class="d-flex gap-2">
            <a href="{{ route('reports.excel', 'programs') }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Export Excel</a>
            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#newProgramCollapse">Buka Form</button>
        </div>
    </div>
    <div class="collapse mt-3" id="newProgramCollapse">
    <form method="POST" action="{{ route('programs.store') }}" enctype="multipart/form-data" class="row g-2">
        @csrf
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Judul Program</label>
            <input type="text" name="title" class="form-control form-control-sm" required>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Kemitraan Induk (Aktif)</label>
            <select name="partnership_id" class="form-select form-select-sm" required>
                @foreach($activePartnerships as $ap)
                    <option value="{{ $ap->id }}">{{ $ap->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Kebijakan Pendukung (Opsional)</label>
            <select name="policy_id" class="form-select form-select-sm">
                <option value="">-- Tidak terikat kebijakan tertentu --</option>
                @foreach($policies as $pol)
                    <option value="{{ $pol->id }}">{{ $pol->reference }} — {{ $pol->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Penanggung Jawab (PIC)</label>
            <select name="lead_id" class="form-select form-select-sm" required>
                @foreach($stakeholders as $s)
                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Target Utama</label>
            <input type="text" name="target" class="form-control form-control-sm" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Tenggat</label>
            <input type="date" name="due_at" value="{{ now()->addMonths(6)->format('Y-m-d') }}" class="form-control form-control-sm" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Pagu Anggaran (Rp)</label>
            <input type="number" name="budget_limit" value="100000000" min="0" class="form-control form-control-sm" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">File PKS (PDF)</label>
            <input type="file" name="pks_file" class="form-control form-control-sm">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Poster Kegiatan (PNG/JPG/PDF)</label>
            <input type="file" name="poster_file" class="form-control form-control-sm">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-sm btn-primary w-100">Buat Program</button>
        </div>
    </form>
    </div>
</div>
@endcan

{{ $programs->links() }}
@endsection
