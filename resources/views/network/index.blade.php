@extends('layouts.app')

@section('title', 'Network Mapping')
@section('page-title', 'Module 2 — Network Mapping & Centrality Analysis')
@section('page-subtitle', 'Visualisasi interaktif Cytoscape.js, Degree/Betweenness Centrality & Network Density')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="tl-kpi-card p-3">
            <div class="text-muted small">Karakteristik Graf</div>
            <div class="fw-bold">Undirected &amp; Weighted</div>
            <small class="text-muted">Bobot 1–5 per kemitraan dari <code>partnership_parties</code></small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="tl-kpi-card p-3">
            <div class="text-muted small">Jumlah Node &amp; Edge</div>
            <h4 class="fw-bold mb-0">{{ $analysis['node_count'] }} Node / {{ $analysis['edge_count'] }} Edge</h4>
            <small class="text-info">Rata-rata derajat: {{ $analysis['avg_degree'] }}</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="tl-kpi-card p-3">
            <div class="text-muted small">Network Density</div>
            <h4 class="fw-bold mb-0">{{ number_format($analysis['network_density'], 4) }}</h4>
            <small class="text-muted">Rumus: 2|E| / (N × (N - 1))</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="tl-kpi-card p-3">
            <div class="text-muted small">Filter Cakupan Graf</div>
            <form method="GET" action="{{ route('network.index') }}" class="d-flex gap-2 mt-1">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="active" @selected($statusFilter === 'active')>Kemitraan Aktif</option>
                    <option value="all" @selected($statusFilter === 'all')>Semua Aktif + Proposal</option>
                    <option value="pending_approvals" @selected($statusFilter === 'pending_approvals')>Menunggu Persetujuan</option>
                </select>
                <a href="{{ route('reports.excel', 'network') }}" class="btn btn-sm btn-outline-success" title="Export Metrik Excel">
                    <i class="bi bi-file-earmark-excel"></i>
                </a>
            </form>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="tl-card p-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <h6 class="fw-bold mb-0"><i class="bi bi-diagram-3 text-primary me-1"></i> Peta Jejaring Stakeholder Pesisir Arunika</h6>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-secondary" onclick="runLayout('cose')">Force (COSE)</button>
                    <button type="button" class="btn btn-outline-secondary" onclick="runLayout('circle')">Lingkaran</button>
                    <button type="button" class="btn btn-outline-secondary" onclick="runLayout('breadthfirst')">Hierarki</button>
                    <button type="button" class="btn btn-outline-primary" onclick="cy.fit()">Reset Zoom</button>
                </div>
            </div>
            <div id="cy" class="tl-cy-container"></div>
            <div class="d-flex flex-wrap gap-2 mt-2 small">
                <span class="badge" style="background:#dc2626">Pemda</span>
                <span class="badge" style="background:#0d9488">DMO</span>
                <span class="badge" style="background:#16a34a">Pokdarwis</span>
                <span class="badge" style="background:#d97706">UMKM</span>
                <span class="badge" style="background:#2563eb">Operator Tur</span>
                <span class="badge" style="background:#7c3aed">Homestay</span>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="tl-card p-3 mb-3">
            <h6 class="fw-bold mb-2">Inspektor Node / Edge</h6>
            <div id="cyInspector" class="small text-muted">
                Klik salah satu node stakeholder atau garis relasi pada peta jejaring untuk melihat Degree Centrality, Betweenness Centrality, dan kemitraan terkait.
            </div>
        </div>

        <div class="tl-card p-3">
            <h6 class="fw-bold mb-2">Definisi &amp; Metode Perhitungan Graf</h6>
            <ul class="small text-muted mb-0 ps-3">
                <li><strong>Representasi:</strong> Graf <em>undirected &amp; weighted</em> dari pasangan stakeholder pada <code>partnership_parties</code>.</li>
                <li><strong>Degree Centrality:</strong> <code>deg(v) / (N - 1)</code> mengukur keterhubungan langsung aktor.</li>
                <li><strong>Betweenness Centrality:</strong> Algoritma Brandes jalur terpendek untuk mendeteksi aktor perantara/jembatan (<em>broker</em>).</li>
                <li><strong>Network Density:</strong> <code>2|E| / (N(N-1))</code> mengukur kerapatan kohesi jejaring destinasi.</li>
            </ul>
        </div>
    </div>
</div>

<div class="tl-card p-3">
    <h6 class="fw-bold mb-3">Identifikasi Stakeholder Strategis (Peringkat Sentralitas)</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Stakeholder</th>
                    <th>Tipe</th>
                    <th>Degree</th>
                    <th>Weighted Degree</th>
                    <th>Degree Centrality</th>
                    <th>Betweenness Centrality</th>
                    <th>Skor Strategis</th>
                    <th>Klasifikasi Peran</th>
                </tr>
            </thead>
            <tbody>
                @foreach($analysis['metrics'] as $m)
                    <tr>
                        <td class="fw-semibold">{{ $m['stakeholder']->name }}</td>
                        <td>{{ $m['stakeholder']->type_label }}</td>
                        <td>{{ $m['degree'] }}</td>
                        <td>{{ $m['weighted_degree'] }}</td>
                        <td>{{ number_format($m['degree_centrality'], 3) }}</td>
                        <td>{{ number_format($m['betweenness_centrality'], 3) }}</td>
                        <td><strong>{{ $m['strategic_score'] }}</strong></td>
                        <td>
                            @if($m['is_strategic'])
                                <span class="badge badge-soft-success">Stakeholder Strategis</span>
                            @else
                                <span class="badge badge-soft-secondary">Mitra Pendukung</span>
                            @endif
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
let cy;
function runLayout(name) {
    if (!cy) return;
    cy.layout({ name, animate: true, padding: 30 }).run();
}

document.addEventListener('DOMContentLoaded', () => {
    const elements = @json($analysis['elements']);
    const typeColors = {
        pemda: '#dc2626',
        dmo: '#0d9488',
        pokdarwis: '#16a34a',
        umkm: '#d97706',
        operator_tur: '#2563eb',
        homestay: '#7c3aed',
        mitra_lain: '#64748b'
    };

    cy = window.cytoscape({
        container: document.getElementById('cy'),
        elements: elements,
        style: [
            {
                selector: 'node',
                style: {
                    'label': 'data(label)',
                    'background-color': (ele) => typeColors[ele.data('type')] || '#0f2942',
                    'width': (ele) => Math.max(28, Math.min(62, 24 + ele.data('strategic_score') * 0.45)),
                    'height': (ele) => Math.max(28, Math.min(62, 24 + ele.data('strategic_score') * 0.45)),
                    'color': '#0f172a',
                    'font-size': '10px',
                    'font-weight': '600',
                    'text-wrap': 'wrap',
                    'text-max-width': '110px',
                    'text-valign': 'bottom',
                    'text-margin-y': 6,
                    'border-width': 2,
                    'border-color': '#ffffff'
                }
            },
            {
                selector: 'edge',
                style: {
                    'width': (ele) => Math.max(1.5, Math.min(8, ele.data('weight'))),
                    'line-color': '#94a3b8',
                    'curve-style': 'bezier',
                    'opacity': 0.8
                }
            },
            {
                selector: ':selected',
                style: {
                    'border-width': 4,
                    'border-color': '#f59e0b',
                    'line-color': '#0d9488'
                }
            }
        ],
        layout: { name: 'cose', padding: 30, animate: true }
    });

    const inspector = document.getElementById('cyInspector');
    cy.on('tap', 'node', (evt) => {
        const d = evt.target.data();
        inspector.innerHTML = `
            <div class="fw-bold text-dark mb-1">${d.label}</div>
            <div class="mb-2"><span class="badge bg-primary">${d.type_label}</span></div>
            <ul class="list-unstyled mb-0">
                <li><strong>Degree:</strong> ${d.degree} (Weighted: ${d.weighted_degree})</li>
                <li><strong>Degree Centrality:</strong> ${d.degree_centrality}</li>
                <li><strong>Betweenness Centrality:</strong> ${d.betweenness_centrality}</li>
                <li><strong>Power / Interest:</strong> ${d.power_score} / ${d.interest_score}</li>
                <li><strong>Skor Strategis:</strong> ${d.strategic_score}</li>
            </ul>
        `;
    });

    cy.on('tap', 'edge', (evt) => {
        const d = evt.target.data();
        inspector.innerHTML = `
            <div class="fw-bold text-dark mb-1">Relasi Kemitraan</div>
            <ul class="list-unstyled mb-0">
                <li><strong>Jumlah Kemitraan:</strong> ${d.partnership_count}</li>
                <li><strong>Total Kekuatan (Bobot):</strong> ${d.weight}</li>
                <li><strong>Jenis Hubungan:</strong> ${d.relationship_type}</li>
                <li class="mt-1"><strong>Program/MoU:</strong><br>${(d.partnerships || []).join('<br>')}</li>
            </ul>
        `;
    });
});
</script>
@endpush
