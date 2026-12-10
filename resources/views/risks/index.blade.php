@extends('layouts.app')

@section('title', 'Manajemen Risiko')
@section('page-title', 'Module 7 — Risk Management & Risk Matrix')
@section('page-subtitle', 'Identifikasi risiko, Risk Score = Probability × Impact, mitigasi, Risk Owner & Residual Risk')

@section('content')
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="tl-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold mb-0">Matriks Risiko 5×5 (Probability × Impact)</h6>
                <small class="text-muted">Ambang Sedang ≥ {{ $mediumThreshold }} • Tinggi ≥ {{ $highThreshold }}</small>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered text-center align-middle small mb-0">
                    <thead>
                        <tr>
                            <th>Impact \ Prob</th>
                            @for($l = 1; $l <= 5; $l++)
                                <th>{{ $l }}</th>
                            @endfor
                        </tr>
                    </thead>
                    <tbody>
                        @for($imp = 5; $imp >= 1; $imp--)
                            <tr>
                                <th class="bg-light">{{ $imp }}</th>
                                @for($lik = 1; $lik <= 5; $lik++)
                                    @php
                                        $cellScore = $imp * $lik;
                                        $cnt = $matrix[$imp][$lik] ?? 0;
                                        $bg = $cellScore >= $highThreshold ? 'bg-danger bg-opacity-25' : ($cellScore >= $mediumThreshold ? 'bg-warning bg-opacity-25' : 'bg-success bg-opacity-25');
                                    @endphp
                                    <td class="{{ $bg }}">
                                        <div class="fw-bold">{{ $cellScore }}</div>
                                        @if($cnt > 0)
                                            <span class="badge bg-dark">{{ $cnt }} risiko</span>
                                        @endif
                                    </td>
                                @endfor
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="tl-card p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-plus-circle text-danger me-1"></i> Identifikasi Risiko Baru</h6>
            <form method="POST" action="{{ route('risks.store') }}" class="row g-2">
                @csrf
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Program Terkait</label>
                    <select name="program_id" class="form-select form-select-sm" required>
                        @foreach($programs as $pr)
                            <option value="{{ $pr->id }}">{{ $pr->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Risk Owner</label>
                    <select name="owner_id" class="form-select form-select-sm" required>
                        @foreach($stakeholders as $s)
                            <option value="{{ $s->id }}" @selected(auth()->user()->stakeholder_id === $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Kategori</label>
                    <select name="category" class="form-select form-select-sm" required>
                        @foreach(['social'=>'Sosial','environmental'=>'Lingkungan','operational'=>'Operasional','financial'=>'Finansial','governance'=>'Tata Kelola'] as $k=>$v)
                            <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Probabilitas (1–5)</label>
                    <input type="number" id="riskLik" name="likelihood" value="3" min="1" max="5" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Dampak (1–5)</label>
                    <input type="number" id="riskImp" name="impact" value="4" min="1" max="5" class="form-control form-control-sm" required>
                </div>
                <div class="col-12">
                    <div class="alert alert-light border py-1 px-2 small mb-0 d-flex justify-content-between align-items-center">
                        <span>Pratinjau Skor Risiko (Probabilitas × Dampak):</span>
                        <span id="riskPreviewBadge" class="badge bg-warning text-dark">12 (Sedang)</span>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Deskripsi Risiko</label>
                    <textarea name="description" rows="2" class="form-control form-control-sm" required></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Rencana Mitigasi</label>
                    <textarea name="mitigation" rows="2" class="form-control form-control-sm" required></textarea>
                </div>
                <div class="col-12">
                    <button class="btn btn-sm btn-danger">Catat Risiko</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="tl-card p-3">
    <h6 class="fw-bold mb-3">Register Risiko &amp; Pemantauan Residual Risk</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Program &amp; Kategori</th>
                    <th>Deskripsi Risiko &amp; Owner</th>
                    <th>Skor Awal (P×I)</th>
                    <th>Mitigasi</th>
                    <th>Residual Risk</th>
                    <th>Update Mitigasi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($risks as $risk)
                    @php $lvl = $risk->levelFromSettings(); @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ str($risk->program?->title)->limit(35) }}</div>
                            <span class="badge bg-light text-dark border">{{ ucfirst($risk->category) }}</span>
                        </td>
                        <td>
                            <div>{{ $risk->description }}</div>
                            <small class="text-muted">Owner: {{ $risk->owner?->name }}</small>
                        </td>
                        <td>
                            <span class="badge badge-soft-{{ $lvl['badge'] }}">{{ $risk->risk_score }} ({{ $risk->likelihood }}×{{ $risk->impact }})</span>
                            <div class="text-muted">{{ $lvl['label'] }}</div>
                        </td>
                        <td>{{ $risk->mitigation }}</td>
                        <td>
                            @if($risk->residual_score)
                                <strong>{{ $risk->residual_score }}</strong> ({{ $risk->residual_likelihood }}×{{ $risk->residual_impact }})
                            @else
                                <span class="text-muted">-</span>
                            @endif
                            <div><span class="badge bg-secondary">{{ $risk->status }}</span></div>
                        </td>
                        <td style="min-width:230px;">
                            @can('update', $risk)
                                <form method="POST" action="{{ route('risks.update', $risk) }}" class="row g-1">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="mitigation" value="{{ $risk->mitigation }}">
                                    <div class="col-3"><input type="number" name="residual_likelihood" value="{{ $risk->residual_likelihood ?? 2 }}" min="1" max="5" class="form-control form-control-sm" title="Residual Prob"></div>
                                    <div class="col-3"><input type="number" name="residual_impact" value="{{ $risk->residual_impact ?? 2 }}" min="1" max="5" class="form-control form-control-sm" title="Residual Impact"></div>
                                    <div class="col-6">
                                        <select name="status" class="form-select form-select-sm">
                                            @foreach(['open','mitigating','monitored','closed'] as $st)
                                                <option value="{{ $st }}" @selected($risk->status === $st)>{{ $st }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12"><button class="btn btn-xs btn-outline-primary py-0 w-100">Simpan</button></div>
                                </form>
                            @endcan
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
    const lik = document.getElementById('riskLik');
    const imp = document.getElementById('riskImp');
    const badge = document.getElementById('riskPreviewBadge');
    const highT = {{ $highThreshold }};
    const medT = {{ $mediumThreshold }};
    function updateRisk() {
        const s = (parseInt(lik.value || 1) * parseInt(imp.value || 1));
        if (s >= highT) {
            badge.className = 'badge bg-danger';
            badge.textContent = s + ' (Tinggi / Kritis)';
        } else if (s >= medT) {
            badge.className = 'badge bg-warning text-dark';
            badge.textContent = s + ' (Sedang)';
        } else {
            badge.className = 'badge bg-success';
            badge.textContent = s + ' (Rendah)';
        }
    }
    if (lik && imp) {
        lik.addEventListener('input', updateRisk);
        imp.addEventListener('input', updateRisk);
        updateRisk();
    }
});
</script>
@endpush
