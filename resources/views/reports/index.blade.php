@extends('layouts.app')

@section('title', 'Laporan & Analisis Desain')
@section('page-title', 'Pusat Laporan Strategis (Excel & PDF) & Analisis Desain Sistem')
@section('page-subtitle', 'Ekspor data Laravel Excel / DomPDF serta dokumentasi kesesuaian TourLink_System_Design.drawio')

@section('content')
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="tl-card p-4 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-file-earmark-excel text-success me-1"></i> Export Spreadsheet (Laravel Excel .xlsx)</h6>
            <div class="d-grid gap-2">
                <a href="{{ route('reports.excel', 'stakeholders') }}" class="btn btn-outline-success text-start d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-people me-2"></i> Data Stakeholder, Kapasitas &amp; Kuadran Power-Interest</span>
                    <span class="badge bg-success">.XLSX</span>
                </a>
                <a href="{{ route('reports.excel', 'network') }}" class="btn btn-outline-success text-start d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-diagram-3 me-2"></i> Metrik Jejaring (Degree, Betweenness Centrality &amp; Skor Strategis)</span>
                    <span class="badge bg-success">.XLSX</span>
                </a>
                <a href="{{ route('reports.excel', 'partnerships') }}" class="btn btn-outline-success text-start d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-file-earmark-check me-2"></i> Register Proposal &amp; Kemitraan Destinasi</span>
                    <span class="badge bg-success">.XLSX</span>
                </a>
                <a href="{{ route('reports.excel', 'programs') }}" class="btn btn-outline-success text-start d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-kanban me-2"></i> Realisasi Program, Anggaran &amp; Distribusi Manfaat</span>
                    <span class="badge bg-success">.XLSX</span>
                </a>
                <a href="{{ route('reports.excel', 'dss') }}" class="btn btn-outline-success text-start d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-sliders me-2"></i> Peringkat DSS Weighted Sum Model (WSM)</span>
                    <span class="badge bg-success">.XLSX</span>
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="tl-card p-4 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-file-earmark-pdf text-danger me-1"></i> Export Dokumen Resmi (DomPDF .pdf)</h6>
            <div class="d-grid gap-2">
                <a href="{{ route('reports.pdf', 'executive-summary') }}" class="btn btn-outline-danger text-start d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-journal-text me-2"></i> Laporan Strategis Eksekutif Jejaring Destinasi Pesisir Arunika</span>
                    <span class="badge bg-danger">.PDF</span>
                </a>
                <a href="{{ route('reports.pdf', 'sustainability-chse') }}" class="btn btn-outline-danger text-start d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-globe2 me-2"></i> Laporan Keberlanjutan (TBL) &amp; Simulasi Internal CHSE</span>
                    <span class="badge bg-danger">.PDF</span>
                </a>
                <a href="{{ route('reports.pdf', 'dss-decisions') }}" class="btn btn-outline-danger text-start d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-signpost-split me-2"></i> Laporan Keputusan Readiness Gate, WSM &amp; Rencana Aksi</span>
                    <span class="badge bg-danger">.PDF</span>
                </a>
            </div>

            <div class="alert alert-light border small mt-3 mb-0">
                <strong>Catatan Lingkup:</strong> Laporan CHSE dalam sistem bersifat simulasi evaluasi internal untuk pembelajaran PAR 207 dan pembinaan mitra, bukan sertifikasi resmi.
            </div>
        </div>
    </div>
</div>

<div class="tl-card p-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-diagram-2 text-primary me-1"></i> Analisis Kesesuaian Rancangan Sistem (<code>TourLink_System_Design.drawio</code>)</h6>
    <p class="small text-muted">
        Hasil pemeriksaan konsistensi antara Use Case, DFD Level 0, DFD Level 1, Flowchart, ERD, dan Activity Diagram terhadap implementasi TourLink:
    </p>
    <div class="table-responsive">
        <table class="table table-sm table-bordered small mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:18%;">Diagram</th>
                    <th style="width:36%;">Temuan Konsistensi &amp; Kesenjangan</th>
                    <th style="width:16%;">Status</th>
                    <th style="width:30%;">Keputusan Implementasi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($designChecks as $chk)
                    <tr>
                        <td class="fw-semibold">{{ $chk['diagram'] }}</td>
                        <td>{{ $chk['temuan'] }}</td>
                        <td><span class="badge badge-soft-info">{{ $chk['status'] }}</span></td>
                        <td>{{ $chk['rekomendasi'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
