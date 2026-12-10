@extends('layouts.app')

@section('title', 'Partnership Management')
@section('page-title', 'Module 3 — Partnership Management & MoU')
@section('page-subtitle', 'Alur proposal, verifikasi DMO, persetujuan multipihak, MoU, dan riwayat perpanjangan')

@section('content')
<div class="tl-card p-3 mb-4">
    <form method="GET" action="{{ route('partnerships.index') }}" class="row g-2 align-items-center">
        <div class="col-md-5">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari judul proposal/kemitraan...">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                @foreach(['draft'=>'Draf','submitted'=>'Diajukan','under_review'=>'Verifikasi DMO','revision_requested'=>'Perlu Revisi','pending_approvals'=>'Menunggu Persetujuan','active'=>'Aktif','rejected'=>'Ditolak'] as $k=>$v)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2 justify-content-md-end">
            <button class="btn btn-sm btn-primary">Filter</button>
            <a href="{{ route('partnerships.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            @can('create', App\Models\Partnership::class)
                <a href="{{ route('partnerships.create') }}" class="btn btn-sm btn-success"><i class="bi bi-plus-circle me-1"></i> Ajukan Proposal</a>
            @endcan
            <a href="{{ route('reports.excel', 'partnerships') }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel"></i></a>
        </div>
    </form>
</div>

<div class="tl-card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-2">
            <thead class="table-light">
                <tr>
                    <th>Judul Kemitraan</th>
                    <th>Pengusul</th>
                    <th>Jenis</th>
                    <th>Periode</th>
                    <th>Pihak Terlibat</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($partnerships as $p)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="{{ asset($p->proposer?->image_path ?: 'images/arunika/hero-arunika.jpg') }}" alt="{{ $p->title }}" class="tl-avatar-img">
                                <div>
                                    <div class="fw-bold">{{ $p->title }}</div>
                                    <div class="text-muted">{{ str($p->objective)->limit(75) }}</div>
                                </div>
                            </div>
                        </td>
                        <td>{{ $p->proposer?->name }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $p->partnership_type }}</span></td>
                        <td>
                            {{ optional($p->starts_at)->format('d M Y') }} – {{ optional($p->ends_at)->format('d M Y') }}
                        </td>
                        <td>
                            <span class="fw-semibold">{{ $p->parties->where('approval_status', 'approved')->count() }}/{{ $p->parties->count() }}</span> disetujui
                        </td>
                        <td><span class="badge badge-soft-{{ $p->status_badge }}">{{ $p->status_label }}</span></td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('partnerships.show', $p) }}" class="btn btn-sm btn-outline-primary py-0">Kelola</a>
                                @can('update', $p)
                                    <a href="{{ route('partnerships.edit', $p) }}" class="btn btn-sm btn-outline-secondary py-0">Edit</a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $partnerships->links() }}
</div>
@endsection
