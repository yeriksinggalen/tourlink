@extends('layouts.app')

@section('title', $partnership->title)
@section('page-title', $partnership->title)
@section('page-subtitle', 'Status: ' . $partnership->status_label . ' • Pengusul: ' . ($partnership->proposer?->name ?? '-'))

@section('content')
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="tl-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <span class="badge badge-soft-{{ $partnership->status_badge }} fs-6">{{ $partnership->status_label }}</span>
                    <span class="badge bg-light text-dark border ms-1">{{ $partnership->partnership_type }}</span>
                    @if($partnership->parentPartnership)
                        <span class="badge bg-info text-dark ms-1">Perpanjangan dari #{{ $partnership->parent_partnership_id }}</span>
                    @endif
                </div>
                <div class="d-flex gap-2">
                    @can('update', $partnership)
                        <a href="{{ route('partnerships.edit', $partnership) }}" class="btn btn-sm btn-outline-primary">Edit / Revisi</a>
                    @endcan
                </div>
            </div>

            <dl class="row small">
                <dt class="col-sm-3">Tujuan</dt><dd class="col-sm-9">{{ $partnership->objective }}</dd>
                <dt class="col-sm-3">Hak &amp; Kewajiban</dt><dd class="col-sm-9">{{ $partnership->rights_obligations }}</dd>
                <dt class="col-sm-3">Manfaat Diharapkan</dt><dd class="col-sm-9">{{ $partnership->expected_benefits ?: '-' }}</dd>
                <dt class="col-sm-3">Risiko Awal</dt><dd class="col-sm-9">{{ $partnership->initial_risks ?: '-' }}</dd>
                <dt class="col-sm-3">Periode Kerja Sama</dt><dd class="col-sm-9">{{ optional($partnership->starts_at)->format('d M Y') }} s.d. {{ optional($partnership->ends_at)->format('d M Y') }}</dd>
                <dt class="col-sm-3">Catatan Review DMO</dt><dd class="col-sm-9">{{ $partnership->review_notes ?: 'Belum direview' }}</dd>
                <dt class="col-sm-3">Dokumen MoU</dt>
                <dd class="col-sm-9">
                    @if($partnership->mou_number)<span class="badge bg-light text-dark border me-1">{{ $partnership->mou_number }}</span>@endif
                    @if($partnership->agreement_path)
                        <a href="{{ asset('storage/' . $partnership->agreement_path) }}" target="_blank" class="btn btn-xs btn-outline-primary py-0">
                            <i class="bi bi-file-earmark-pdf me-1"></i> Lihat / Unduh MoU
                        </a>
                    @else
                        <span class="text-muted">Belum diunggah</span>
                    @endif
                </dd>
                <dt class="col-sm-3">Dokumen PKS</dt>
                <dd class="col-sm-9">
                    @if($partnership->pks_number)<span class="badge bg-light text-dark border me-1">{{ $partnership->pks_number }}</span>@endif
                    @if($partnership->pks_path)
                        <a href="{{ asset('storage/' . $partnership->pks_path) }}" target="_blank" class="btn btn-xs btn-outline-success py-0">
                            <i class="bi bi-file-earmark-text me-1"></i> Lihat / Unduh PKS
                        </a>
                    @else
                        <span class="text-muted">Belum diunggah</span>
                    @endif
                </dd>
            </dl>
        </div>

        <div class="tl-card p-4">
            <h6 class="fw-bold mb-3">Para Pihak &amp; Status Persetujuan Multipihak</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>Stakeholder</th>
                            <th>Peran</th>
                            <th>Relasi (Bobot)</th>
                            <th>Status</th>
                            <th>Aksi Persetujuan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($partnership->parties as $party)
                            <tr>
                                <td class="fw-semibold">{{ $party->stakeholder?->name }}</td>
                                <td>{{ ucfirst($party->role_in_partnership) }}</td>
                                <td>{{ $party->relationship_type }} ({{ $party->relationship_strength }}/5)</td>
                                <td>
                                    <span class="badge badge-soft-{{ $party->approval_status === 'approved' ? 'success' : ($party->approval_status === 'rejected' ? 'danger' : 'warning') }}">
                                        {{ ucfirst($party->approval_status) }}
                                    </span>
                                    @if($party->approved_at)
                                        <div class="text-muted" style="font-size:0.7rem;">{{ $party->approved_at->format('d M Y') }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($partnership->status === 'pending_approvals' && (auth()->user()->isAdmin() || auth()->user()->stakeholder_id === $party->stakeholder_id))
                                        <form method="POST" action="{{ route('partnerships.approve_party', $partnership) }}" class="d-flex gap-1">
                                            @csrf
                                            <input type="hidden" name="party_id" value="{{ $party->id }}">
                                            <button name="approval_status" value="approved" class="btn btn-xs btn-success py-0 px-2">Setujui</button>
                                            <button name="approval_status" value="revision_requested" class="btn btn-xs btn-warning py-0 px-2">Revisi</button>
                                            <button name="approval_status" value="rejected" class="btn btn-xs btn-danger py-0 px-2">Tolak</button>
                                        </form>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @can('verify', $partnership)
            @if(in_array($partnership->status, ['submitted', 'under_review', 'revision_requested']))
                <div class="tl-card p-3 mb-4 border-primary">
                    <h6 class="fw-bold mb-2 text-primary"><i class="bi bi-check2-square me-1"></i> Verifikasi Kelengkapan (DMO)</h6>
                    <form method="POST" action="{{ route('partnerships.verify', $partnership) }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Keputusan Verifikasi</label>
                            <select name="decision" class="form-select form-select-sm" required>
                                <option value="approve_verification">Layak Diproses -> Persetujuan Para Pihak</option>
                                <option value="request_revision">Kembalikan untuk Revisi</option>
                                <option value="reject">Tolak Proposal</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Catatan Verifikasi</label>
                            <textarea name="review_notes" rows="3" class="form-control form-control-sm" required></textarea>
                        </div>
                        <button class="btn btn-sm btn-primary w-100">Simpan Verifikasi</button>
                    </form>
                </div>
            @endif
        @endcan

        @can('renew', $partnership)
            @if($partnership->status === 'active')
                <div class="tl-card p-3 mb-4">
                    <h6 class="fw-bold mb-2"><i class="bi bi-arrow-repeat me-1"></i> Perpanjangan Kemitraan</h6>
                    <form method="POST" action="{{ route('partnerships.renew', $partnership) }}" class="row g-2">
                        @csrf
                        <div class="col-6">
                            <label class="form-label small">Mulai Baru</label>
                            <input type="date" name="starts_at" value="{{ optional($partnership->ends_at)->addDay()->format('Y-m-d') ?? now()->format('Y-m-d') }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Berakhir Baru</label>
                            <input type="date" name="ends_at" value="{{ optional($partnership->ends_at)->addYear()->format('Y-m-d') ?? now()->addYear()->format('Y-m-d') }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12">
                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="Catatan perpanjangan...">
                        </div>
                        <div class="col-12">
                            <button class="btn btn-sm btn-outline-success w-100">Buat Usulan Perpanjangan</button>
                        </div>
                    </form>
                </div>
            @endif
        @endcan

        <div class="tl-card p-3">
            <h6 class="fw-bold mb-2"><i class="bi bi-clock-history me-1"></i> Riwayat Perubahan Status</h6>
            @forelse($partnership->histories as $h)
                <div class="border-bottom py-2 small">
                    <div class="fw-semibold">{{ strtoupper($h->action) }}
                        <span class="text-muted fw-normal">({{ $h->from_status ?? '-' }} → {{ $h->to_status }})</span>
                    </div>
                    <div class="text-muted">{{ $h->notes }}</div>
                    <div class="text-muted" style="font-size:0.7rem;">Oleh {{ $h->user?->name ?? 'Sistem' }} • {{ optional($h->created_at)->format('d M Y H:i') }}</div>
                </div>
            @empty
                <div class="text-muted small">Belum ada riwayat.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
