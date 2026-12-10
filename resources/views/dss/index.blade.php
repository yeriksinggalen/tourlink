@extends('layouts.app')

@section('title', 'Decision Support System (DSS)')
@section('page-title', 'Module 12 — Decision Support System (Weighted Sum Model & Readiness Gate)')
@section('page-subtitle', 'Penentuan prioritas pengembangan kemitraan dengan Weighted Sum Model (WSM) dan keputusan tindak lanjut')

@section('content')
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="tl-card p-3 h-100">
            <h6 class="fw-bold mb-2"><i class="bi bi-calculator text-primary me-1"></i> Kalkulator &amp; Evaluasi Weighted Sum Model (WSM)</h6>
            <p class="small text-muted mb-3">
                Rumus: <code>Skor WSM = Σ (Bobot_i × Skor Kriteria_i)</code>. Bobot aktif:
                Urgensi ({{ ($weights['urgency'] ?? 0.2) * 100 }}%), Dampak ({{ ($weights['impact'] ?? 0.25) * 100 }}%),
                Kelayakan ({{ ($weights['feasibility'] ?? 0.15) * 100 }}%), Inklusivitas ({{ ($weights['inclusivity'] ?? 0.15) * 100 }}%),
                Keberlanjutan ({{ ($weights['sustainability'] ?? 0.15) * 100 }}%), Sumber Daya ({{ ($weights['resource_availability'] ?? 0.10) * 100 }}%).
            </p>

            @can('create', App\Models\Decision::class)
                <form method="POST" action="{{ route('dss.wsm.store') }}" class="row g-2">
                    @csrf
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Nama Skenario / Prioritas Kemitraan</label>
                        <input type="text" name="title" class="form-control form-control-sm" placeholder="Contoh: Ekspansi Ekowisata Teluk Arunika" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kemitraan Terkait (Opsional)</label>
                        <select name="partnership_id" class="form-select form-select-sm">
                            <option value="">-- Pilih Kemitraan --</option>
                            @foreach($partnerships as $p)
                                <option value="{{ $p->id }}">{{ $p->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Program Terkait (Opsional)</label>
                        <select name="program_id" class="form-select form-select-sm">
                            <option value="">-- Pilih Program --</option>
                            @foreach($programs as $pr)
                                <option value="{{ $pr->id }}">{{ $pr->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-4"><label class="form-label small">Urgensi (0-100)</label><input type="number" name="urgency_score" value="80" min="0" max="100" class="form-control form-control-sm wsm-input" data-key="urgency" required></div>
                    <div class="col-4"><label class="form-label small">Dampak (0-100)</label><input type="number" name="impact_score" value="85" min="0" max="100" class="form-control form-control-sm wsm-input" data-key="impact" required></div>
                    <div class="col-4"><label class="form-label small">Kelayakan (0-100)</label><input type="number" name="feasibility_score" value="78" min="0" max="100" class="form-control form-control-sm wsm-input" data-key="feasibility" required></div>
                    <div class="col-4"><label class="form-label small">Inklusivitas (0-100)</label><input type="number" name="inclusivity_score" value="82" min="0" max="100" class="form-control form-control-sm wsm-input" data-key="inclusivity" required></div>
                    <div class="col-4"><label class="form-label small">Keberlanjutan (0-100)</label><input type="number" name="sustainability_score" value="84" min="0" max="100" class="form-control form-control-sm wsm-input" data-key="sustainability" required></div>
                    <div class="col-4"><label class="form-label small">Sumber Daya (0-100)</label><input type="number" name="resource_availability_score" value="72" min="0" max="100" class="form-control form-control-sm wsm-input" data-key="resource_availability" required></div>
                    <div class="col-12">
                        <div class="alert alert-light border py-2 px-3 small mb-1 d-flex justify-content-between align-items-center">
                            <span>Simulasi Skor WSM Langsung:</span>
                            <span><strong id="liveWsmScore" class="text-primary fs-6">81.25</strong> <span id="liveWsmBadge" class="badge bg-success ms-1">Prioritas Tinggi</span></span>
                        </div>
                    </div>
                    <div class="col-12"><input type="text" name="notes" class="form-control form-control-sm" placeholder="Catatan analisis DSS..."></div>
                    <div class="col-12"><button class="btn btn-sm btn-primary w-100">Hitung &amp; Simpan Skor WSM</button></div>
                </form>
            @else
                <div class="alert alert-info small">Anda memiliki akses lihat terhadap peringkat DSS. Keputusan ditetapkan oleh DMO, Pemerintah Daerah, atau Administrator.</div>
            @endcan
        </div>
    </div>

    <div class="col-lg-6">
        <div class="tl-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold mb-0">Grafik Peringkat Prioritas WSM</h6>
                <a href="{{ route('reports.excel', 'dss') }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Export Excel</a>
            </div>
            <canvas id="wsmChart" height="210"></canvas>
        </div>
    </div>
</div>

<div class="tl-card p-3 mb-4">
    <h6 class="fw-bold mb-3">Hasil Pemeringkatan Weighted Sum Model (WSM)</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Peringkat &amp; Alternatif</th>
                    <th>Urgensi</th>
                    <th>Dampak</th>
                    <th>Kelayakan</th>
                    <th>Inklusivitas</th>
                    <th>Keberlanjutan</th>
                    <th>Sumber Daya</th>
                    <th>Skor WSM</th>
                    <th>Prioritas</th>
                </tr>
            </thead>
            <tbody>
                @foreach($evaluations as $idx => $ev)
                    <tr>
                        <td><strong>#{{ $idx + 1 }}</strong> {{ $ev->title }}</td>
                        <td>{{ $ev->urgency_score }}</td>
                        <td>{{ $ev->impact_score }}</td>
                        <td>{{ $ev->feasibility_score }}</td>
                        <td>{{ $ev->inclusivity_score }}</td>
                        <td>{{ $ev->sustainability_score }}</td>
                        <td>{{ $ev->resource_availability_score }}</td>
                        <td><strong class="text-primary fs-6">{{ $ev->wsm_score }}</strong></td>
                        <td><span class="badge bg-{{ $ev->wsm_score >= 80 ? 'success' : ($ev->wsm_score >= 65 ? 'warning text-dark' : 'secondary') }}">{{ $ev->priority_label }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="tl-card p-3 h-100">
            <h6 class="fw-bold mb-2"><i class="bi bi-signpost-split text-success me-1"></i> Readiness Gate (Sesuai Flowchart)</h6>
            <p class="small text-muted">Menghitung Readiness Index program dari asesmen, progres, dan penalti risiko tinggi lalu menetapkan keputusan manusia.</p>
            <div class="table-responsive mb-3">
                <table class="table table-sm small mb-0">
                    <thead class="table-light"><tr><th>Program</th><th>Readiness</th><th>Rekomendasi Sistem</th></tr></thead>
                    <tbody>
                        @foreach($programs as $pr)
                            @php $r = $programReadiness[$pr->id]; @endphp
                            <tr>
                                <td>{{ str($pr->title)->limit(38) }}</td>
                                <td><strong>{{ $r['readiness_score'] }}</strong></td>
                                <td><span class="badge bg-info text-dark">{{ $r['recommended_outcome'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @can('create', App\Models\Decision::class)
                <form method="POST" action="{{ route('dss.decisions.store') }}" class="row g-2 border-top pt-3">
                    @csrf
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Pilih Program</label>
                        <select name="program_id" class="form-select form-select-sm" required>
                            @foreach($programs as $pr)
                                <option value="{{ $pr->id }}">{{ $pr->title }} (Readiness: {{ $programReadiness[$pr->id]['readiness_score'] }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Keputusan Readiness Gate</label>
                        <select name="outcome" class="form-select form-select-sm" required>
                            <option value="continue_expand">Lanjutkan / Perluas Kemitraan</option>
                            <option value="fix_action_plan">Perbaiki &amp; Rencana Aksi</option>
                            <option value="redesign">Rancang Ulang Kemitraan</option>
                        </select>
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Tanggal Keputusan</label>
                        <input type="date" name="date" value="{{ now()->format('Y-m-d') }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-12">
                        <textarea name="rationale" rows="2" class="form-control form-control-sm" placeholder="Dasar pertimbangan keputusan..." required></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">PIC Action Item</label>
                        <select name="action_owner_id" class="form-select form-select-sm" required>
                            @foreach($stakeholders as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tenggat Action Item</label>
                        <input type="date" name="action_due_at" value="{{ now()->addDays(30)->format('Y-m-d') }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-12"><input type="text" name="action_description" class="form-control form-control-sm" placeholder="Deskripsi rencana aksi tindak lanjut..." required></div>
                    <div class="col-12"><input type="text" name="action_target" class="form-control form-control-sm" placeholder="Target capaian (opsional)"></div>
                    <div class="col-12"><button class="btn btn-sm btn-success w-100">Tetapkan Keputusan &amp; Action Item</button></div>
                </form>
            @endcan
        </div>
    </div>

    <div class="col-lg-7">
        <div class="tl-card p-3 h-100">
            <h6 class="fw-bold mb-3">Keputusan Tersimpan &amp; Monitoring Tindak Lanjut</h6>
            @foreach($decisions as $dec)
                <div class="border rounded-3 p-3 mb-3 small">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="badge badge-soft-{{ $dec->outcome_badge }}">{{ $dec->outcome_label }}</span>
                            <strong class="ms-1">{{ $dec->program?->title }}</strong>
                        </div>
                        <span class="text-muted">{{ $dec->date->format('d M Y') }}</span>
                    </div>
                    <div class="mt-1 text-muted">Readiness: <strong>{{ $dec->readiness_score }}</strong>
                        @if($dec->dss_wsm_score) • WSM: <strong>{{ $dec->dss_wsm_score }}</strong> @endif
                        • Oleh: {{ $dec->decider?->name }}
                    </div>
                    <p class="mt-1 mb-2">{{ $dec->rationale }}</p>

                    @foreach($dec->actionItems as $ai)
                        <div class="bg-light rounded p-2 d-flex justify-content-between align-items-center flex-wrap gap-2 mt-1">
                            <div>
                                <div><strong>Tindak Lanjut:</strong> {{ $ai->description }}</div>
                                <div class="text-muted">PIC: {{ $ai->owner?->name }} • Tenggat: {{ $ai->due_at->format('d M Y') }} • Target: {{ $ai->target ?? '-' }}</div>
                            </div>
                            @can('updateActionItem', $ai)
                                <form method="POST" action="{{ route('action-items.update', $ai) }}" class="d-flex gap-1">
                                    @csrf @method('PUT')
                                    <select name="status" class="form-select form-select-sm">
                                        @foreach(['pending','in_progress','completed','overdue'] as $st)
                                            <option value="{{ $st }}" @selected($ai->status === $st)>{{ $st }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary">Update</button>
                                </form>
                            @else
                                <span class="badge bg-secondary">{{ $ai->status }}</span>
                            @endcan
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const weights = @json($weights);
    const totalWeight = Object.values(weights).reduce((a, b) => a + parseFloat(b || 0), 0) || 1;
    function updateLiveWsm() {
        const inputs = document.querySelectorAll('.wsm-input');
        if (!inputs.length) return;
        let sum = 0;
        inputs.forEach(inp => {
            const key = inp.dataset.key;
            const val = parseFloat(inp.value || 0);
            const w = parseFloat(weights[key] || 0);
            sum += val * (w / totalWeight);
        });
        const score = sum.toFixed(2);
        const scoreEl = document.getElementById('liveWsmScore');
        const badgeEl = document.getElementById('liveWsmBadge');
        if (scoreEl && badgeEl) {
            scoreEl.textContent = score;
            if (sum >= 80) {
                badgeEl.className = 'badge bg-success ms-1';
                badgeEl.textContent = 'Prioritas Tinggi';
            } else if (sum >= 65) {
                badgeEl.className = 'badge bg-warning text-dark ms-1';
                badgeEl.textContent = 'Prioritas Sedang';
            } else {
                badgeEl.className = 'badge bg-secondary ms-1';
                badgeEl.textContent = 'Prioritas Rendah';
            }
        }
    }
    document.querySelectorAll('.wsm-input').forEach(inp => inp.addEventListener('input', updateLiveWsm));
    updateLiveWsm();

    const evals = @json($evaluations);
    new window.Chart(document.getElementById('wsmChart'), {
        type: 'bar',
        data: {
            labels: evals.map(e => e.title.split(' ').slice(0, 4).join(' ')),
            datasets: [{
                label: 'Skor WSM',
                data: evals.map(e => e.wsm_score),
                backgroundColor: evals.map(e => e.wsm_score >= 80 ? '#16a34a' : (e.wsm_score >= 65 ? '#d97706' : '#64748b'))
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            scales: { x: { min: 0, max: 100 } },
            plugins: { legend: { display: false } }
        }
    });
});
</script>
@endpush
