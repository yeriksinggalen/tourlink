@extends('layouts.app')

@section('title', $program->title)
@section('page-title', $program->title)
@section('page-subtitle', 'PIC: ' . ($program->lead?->name ?? '-') . ' • Pagu: Rp ' . number_format((float) $program->budget_limit, 0, ',', '.'))

@section('content')
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="tl-card p-4 h-100">
            <h6 class="fw-bold mb-3">Ringkasan Program, Output &amp; Outcome</h6>
            <dl class="row small">
                <dt class="col-sm-3">Kemitraan</dt><dd class="col-sm-9"><a href="{{ route('partnerships.show', $program->partnership) }}">{{ $program->partnership?->title }}</a></dd>
                <dt class="col-sm-3">Kebijakan</dt><dd class="col-sm-9">{{ $program->policy?->title ?? '-' }}</dd>
                <dt class="col-sm-3">Target</dt><dd class="col-sm-9">{{ $program->target }}</dd>
                <dt class="col-sm-3">Tenggat</dt><dd class="col-sm-9">{{ $program->due_at->format('d M Y') }}</dd>
                <dt class="col-sm-3">Output</dt><dd class="col-sm-9">{{ $program->output_summary ?: '-' }}</dd>
                <dt class="col-sm-3">Outcome</dt><dd class="col-sm-9">{{ $program->outcome_summary ?: '-' }}</dd>
                <dt class="col-sm-3">Dokumen PKS &amp; Poster</dt>
                <dd class="col-sm-9 d-flex flex-wrap gap-2 align-items-center">
                    @if($program->pks_path)
                        <a href="{{ asset('storage/' . $program->pks_path) }}" target="_blank" class="btn btn-xs btn-outline-success py-0">
                            <i class="bi bi-file-earmark-text me-1"></i> Unduh PKS Program
                        </a>
                    @endif
                    @if($program->poster_path)
                        <a href="{{ asset('storage/' . $program->poster_path) }}" target="_blank" class="btn btn-xs btn-outline-primary py-0">
                            <i class="bi bi-image me-1"></i> Lihat Poster Kegiatan
                        </a>
                    @endif
                    @if(!$program->pks_path && !$program->poster_path)
                        <span class="text-muted">Belum ada berkas PKS/Poster.</span>
                    @endif
                </dd>
            </dl>

            @if($program->poster_path && preg_match('/\.(png|jpe?g|webp)$/i', $program->poster_path))
                <div class="mb-3">
                    <a href="{{ asset('storage/' . $program->poster_path) }}" target="_blank">
                        <img src="{{ asset('storage/' . $program->poster_path) }}" alt="Poster {{ $program->title }}" class="img-fluid rounded border" style="max-height:220px;">
                    </a>
                </div>
            @endif

            @can('update', $program)
                <form method="POST" action="{{ route('programs.update', $program) }}" enctype="multipart/form-data" class="row g-2 border-top pt-3 mt-2">
                    @csrf @method('PUT')
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            @foreach(['planned','active','completed','on_hold','cancelled'] as $st)
                                <option value="{{ $st }}" @selected($program->status === $st)>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Pagu Anggaran (Rp)</label>
                        <input type="number" name="budget_limit" value="{{ (float) $program->budget_limit }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Ringkasan Output</label>
                        <input type="text" name="output_summary" value="{{ $program->output_summary }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Ringkasan Outcome</label>
                        <input type="text" name="outcome_summary" value="{{ $program->outcome_summary }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Unggah / Perbarui PKS (PDF)</label>
                        <input type="file" name="pks_file" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Unggah / Perbarui Poster Kegiatan</label>
                        <input type="file" name="poster_file" class="form-control form-control-sm">
                    </div>
                    <div class="col-12">
                        <button class="btn btn-sm btn-primary">Perbarui Program</button>
                    </div>
                </form>
            @endcan
        </div>
    </div>

    <div class="col-lg-5">
        @can('submitProgress', $program)
            <div class="tl-card p-4 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-upload text-success me-1"></i> Lapor Progres, Realisasi &amp; Bukti</h6>
                @if($program->allocations->isNotEmpty())
                    <form method="POST" action="{{ route('programs.progress.store', $program) }}" enctype="multipart/form-data" class="row g-2">
                        @csrf
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Alokasi Mitra</label>
                            <select name="allocation_id" class="form-select form-select-sm" required>
                                @foreach($program->allocations as $alloc)
                                    <option value="{{ $alloc->id }}">{{ $alloc->stakeholder?->name }} (Alokasi: Rp {{ number_format((float)$alloc->allocated_amount, 0, ',', '.') }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal Lapor</label>
                            <input type="date" name="reported_at" value="{{ now()->format('Y-m-d') }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Progres (%)</label>
                            <input type="number" name="progress_pct" value="80" min="0" max="100" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Realisasi (Rp)</label>
                            <input type="number" name="realized_amount" class="form-control form-control-sm" placeholder="Opsional">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Manfaat Ekonomi (Rp)</label>
                            <input type="number" name="benefit_amount" class="form-control form-control-sm" placeholder="Opsional">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Catatan Pelaksanaan</label>
                            <textarea name="notes" rows="2" class="form-control form-control-sm" required></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Bukti Pelaksanaan (PDF/Gambar)</label>
                            <input type="file" name="evidence_file" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <button class="btn btn-sm btn-success w-100">Kirim Laporan Progres</button>
                        </div>
                    </form>
                @else
                    <p class="small text-muted">Belum ada alokasi sumber daya untuk program ini.</p>
                @endif
            </div>
        @endcan
    </div>
</div>

<div class="tl-card p-4 mb-4">
    <h6 class="fw-bold mb-3">Pembagian Sumber Daya, Kontribusi &amp; Manfaat Mitra</h6>
    @can('manageAllocations', $program)
        <form method="POST" action="{{ route('programs.allocations.store', $program) }}" class="row g-2 mb-3 p-3 bg-light rounded-3">
            @csrf
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Stakeholder</label>
                <select name="stakeholder_id" class="form-select form-select-sm" required>
                    @foreach($stakeholders as $s)
                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Jenis Sumber Daya</label>
                <select name="resource_type" class="form-select form-select-sm" required>
                    <option value="budget">Anggaran</option>
                    <option value="human_resource">SDM / Pemandu</option>
                    <option value="facility">Fasilitas</option>
                    <option value="in_kind">In-Kind / Produk</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Deskripsi Kontribusi</label>
                <input type="text" name="contribution_description" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Diminta (Rp)</label>
                <input type="number" name="requested_amount" value="25000000" min="0" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Dialokasikan (Rp)</label>
                <input type="number" name="allocated_amount" value="20000000" min="0" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Manfaat (Rp)</label>
                <input type="number" name="benefit_amount" value="25000000" min="0" class="form-control form-control-sm">
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Catatan Manfaat</label>
                <input type="text" name="benefit_notes" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-sm btn-primary w-100">Simpan Alokasi</button>
            </div>
        </form>
    @endcan

    <div class="table-responsive">
        <table class="table table-sm small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Stakeholder</th>
                    <th>Sumber Daya &amp; Kontribusi</th>
                    <th>Alokasi (Rp)</th>
                    <th>Realisasi (Rp)</th>
                    <th>Manfaat (Rp)</th>
                    <th>Progres Terakhir</th>
                </tr>
            </thead>
            <tbody>
                @foreach($program->allocations as $alloc)
                    <tr>
                        <td class="fw-semibold">{{ $alloc->stakeholder?->name }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $alloc->resource_type }}</span> {{ $alloc->contribution_description }}</td>
                        <td>{{ number_format((float) $alloc->allocated_amount, 0, ',', '.') }}</td>
                        <td>{{ number_format((float) $alloc->realized_amount, 0, ',', '.') }}</td>
                        <td class="text-success fw-semibold">{{ number_format((float) $alloc->benefit_amount, 0, ',', '.') }}</td>
                        <td>
                            @if($alloc->latestProgress)
                                {{ $alloc->latestProgress->progress_pct }}%
                                <span class="badge bg-secondary">{{ $alloc->latestProgress->validation_status }}</span>
                                @if($alloc->latestProgress->evidence_path)
                                    <a href="{{ asset('storage/' . $alloc->latestProgress->evidence_path) }}" target="_blank" class="btn btn-xs btn-outline-info py-0 ms-1">
                                        <i class="bi bi-paperclip"></i> Bukti
                                    </a>
                                @endif
                            @else
                                <span class="text-muted">0%</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
