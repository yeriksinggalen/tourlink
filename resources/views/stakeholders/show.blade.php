@extends('layouts.app')

@section('title', $stakeholder->name)
@section('page-title', $stakeholder->name)
@section('page-subtitle', $stakeholder->type_label . ' • Kuadran ' . $stakeholder->power_interest_quadrant)

@section('content')
<div class="tl-hero-banner mb-4 shadow-sm" style="background-image: url('{{ asset($stakeholder->image_path ?: 'images/arunika/hero-arunika.jpg') }}');">
    <div class="tl-hero-overlay p-4 d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <span class="badge bg-primary me-1">{{ $stakeholder->type_label }}</span>
            <span class="badge bg-{{ $stakeholder->status === 'verified' ? 'success' : 'warning text-dark' }}">{{ ucfirst($stakeholder->status) }}</span>
            <h4 class="fw-bold mt-2 mb-1">{{ $stakeholder->name }}</h4>
            <p class="small text-white-50 mb-0">{{ $stakeholder->address ?: 'Destinasi Pesisir Arunika' }}</p>
        </div>
        <div class="d-flex gap-2">
            @can('update', $stakeholder)
                <a href="{{ route('stakeholders.edit', $stakeholder) }}" class="btn btn-sm btn-light">Edit Profil</a>
            @endcan
            @can('verify', $stakeholder)
                <form method="POST" action="{{ route('stakeholders.verify', $stakeholder) }}" class="d-inline">
                    @csrf
                    <input type="hidden" name="status" value="{{ $stakeholder->status === 'verified' ? 'suspended' : 'verified' }}">
                    <button class="btn btn-sm btn-{{ $stakeholder->status === 'verified' ? 'outline-light' : 'success' }}">
                        {{ $stakeholder->status === 'verified' ? 'Tangguhkan' : 'Verifikasi Organisasi' }}
                    </button>
                </form>
            @endcan
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="tl-card p-4 h-100">
            <h6 class="fw-bold mb-2">Profil &amp; Peran dalam Jejaring</h6>
            <p class="text-muted">{{ $stakeholder->description }}</p>
            <dl class="row small mb-0">
                <dt class="col-sm-3">Kontak</dt><dd class="col-sm-9">{{ $stakeholder->contact ?: '-' }}</dd>
                <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9">{{ $stakeholder->address ?: '-' }}</dd>
                <dt class="col-sm-3">Klasifikasi</dt><dd class="col-sm-9">{{ ucfirst($stakeholder->classification) }}</dd>
                <dt class="col-sm-3">Kuadran Power-Interest</dt><dd class="col-sm-9">{{ $stakeholder->power_interest_quadrant }}</dd>
                <dt class="col-sm-3">Diverifikasi pada</dt><dd class="col-sm-9">{{ optional($stakeholder->verified_at)->format('d M Y H:i') ?? 'Belum diverifikasi' }}</dd>
            </dl>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="tl-card p-4 h-100">
            <h6 class="fw-bold mb-3">Skor Kapasitas &amp; Pengaruh</h6>
            <div class="mb-3">
                <div class="d-flex justify-content-between small"><span>Kapasitas Organisasi</span><strong>{{ $stakeholder->capacity_score }}/100</strong></div>
                <div class="progress" style="height:8px;"><div class="progress-bar bg-primary" style="width:{{ $stakeholder->capacity_score }}%"></div></div>
            </div>
            <div class="mb-3">
                <div class="d-flex justify-content-between small"><span>Power (Pengaruh)</span><strong>{{ $stakeholder->power_score }}/100</strong></div>
                <div class="progress" style="height:8px;"><div class="progress-bar bg-danger" style="width:{{ $stakeholder->power_score }}%"></div></div>
            </div>
            <div class="mb-3">
                <div class="d-flex justify-content-between small"><span>Interest (Kepentingan)</span><strong>{{ $stakeholder->interest_score }}/100</strong></div>
                <div class="progress" style="height:8px;"><div class="progress-bar bg-info" style="width:{{ $stakeholder->interest_score }}%"></div></div>
            </div>
            <div>
                <div class="d-flex justify-content-between small"><span>Simulasi Kesiapan CHSE</span><strong>{{ $stakeholder->chse_readiness_score }}%</strong></div>
                <div class="progress" style="height:8px;"><div class="progress-bar bg-success" style="width:{{ $stakeholder->chse_readiness_score }}%"></div></div>
            </div>
        </div>
    </div>
</div>

<div class="tl-card p-3">
    <h6 class="fw-bold mb-3">Keterlibatan Kemitraan &amp; Program</h6>
    <div class="table-responsive">
        <table class="table table-sm small mb-0">
            <thead class="table-light"><tr><th>Kemitraan</th><th>Peran</th><th>Tipe Relasi</th><th>Kekuatan</th><th>Persetujuan</th></tr></thead>
            <tbody>
                @forelse($stakeholder->partnershipParties as $party)
                    <tr>
                        <td><a href="{{ route('partnerships.show', $party->partnership) }}">{{ $party->partnership->title }}</a></td>
                        <td>{{ ucfirst($party->role_in_partnership) }}</td>
                        <td>{{ $party->relationship_type }}</td>
                        <td>{{ $party->relationship_strength }}/5</td>
                        <td><span class="badge bg-secondary">{{ $party->approval_status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted text-center">Belum terlibat dalam kemitraan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
