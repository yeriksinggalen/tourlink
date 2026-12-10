<?php

namespace App\Http\Controllers;

use App\Exports\TourLinkArrayExport;
use App\Models\Decision;
use App\Models\DssEvaluation;
use App\Models\Partnership;
use App\Models\Policy;
use App\Models\Program;
use App\Models\Risk;
use App\Models\Stakeholder;
use App\Services\AnalyticsService;
use App\Services\NetworkAnalysisService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(AnalyticsService $analyticsService, NetworkAnalysisService $networkService): View
    {
        $summary = $analyticsService->getDashboardSummary();
        $network = $networkService->analyze('active');
        $decisions = Decision::with('program', 'decider')->latest('date')->get();
        $dssEvaluations = DssEvaluation::orderByDesc('wsm_score')->get();

        // Dokumentasi hasil pemeriksaan kesesuaian TourLink_System_Design.drawio
        $designChecks = [
            [
                'diagram' => '01 Use Case',
                'temuan' => '7 role (Admin, Pemda, DMO, Pokdarwis, UMKM, Operator Tur, Homestay) dengan pewarisan Mitra Operasional telah sesuai.',
                'status' => 'Konsisten',
                'rekomendasi' => 'Dipertahankan melalui Role model & EnsureUserHasRole + Policies.',
            ],
            [
                'diagram' => '02 DFD Level 0 & 03 DFD Level 1',
                'temuan' => 'Arus data 4 entitas eksternal, 6 proses (1.0–6.0), dan 6 data store (D1–D6) konsisten. Modul 5 (Forum/Rapat/Notifikasi) belum tercantum sebagai data store terpisah.',
                'status' => 'Diperluas Terdokumentasi',
                'rekomendasi' => 'Ditambahkan tabel communications, communication_replies, meetings, internal_notifications sebagai pendukung Proses 3.0 & 6.0 tanpa mengubah D1–D6.',
            ],
            [
                'diagram' => '04 Flowchart & 06 Activity Diagram',
                'temuan' => 'Alur proposal -> verifikasi DMO -> persetujuan multipihak -> program -> progres/risiko -> evaluasi -> Readiness Gate konsisten.',
                'status' => 'Konsisten',
                'rekomendasi' => 'Readiness Gate membaca ambang yang dapat dikonfigurasi Administrator dan menyimpan threshold_snapshot.',
            ],
            [
                'diagram' => '05 ERD',
                'temuan' => '16 tabel inti ERD lengkap. Penyesuaian diperlukan: (1) kolom username pada users untuk login username default, (2) tabel partnership_histories untuk riwayat perpanjangan Modul 3, (3) dss_evaluations & system_settings untuk WSM Modul 12 & parameter admin.',
                'status' => 'Diperluas Kompatibel',
                'rekomendasi' => 'Seluruh 16 tabel & constraint ERD dipertahankan persis, ditambah kolom/tabel ekstensi terintegrasi.',
            ],
        ];

        return view('reports.index', compact('summary', 'network', 'decisions', 'dssEvaluations', 'designChecks'));
    }

    public function exportExcel(string $type, NetworkAnalysisService $networkService): BinaryFileResponse
    {
        return match ($type) {
            'stakeholders' => Excel::download(
                new TourLinkArrayExport(
                    Stakeholder::orderBy('id')->get()->map(fn ($s) => [
                        $s->id, $s->name, $s->type_label, $s->classification, $s->status,
                        $s->capacity_score, $s->interest_score, $s->power_score, $s->power_interest_quadrant,
                        $s->chse_readiness_score, $s->contact,
                    ])->all(),
                    ['ID', 'Nama Stakeholder', 'Tipe', 'Klasifikasi', 'Status', 'Kapasitas', 'Interest', 'Power', 'Kuadran P-I', 'Skor CHSE', 'Kontak'],
                    'Stakeholder Arunika'
                ),
                'tourlink-stakeholders.xlsx'
            ),
            'partnerships' => Excel::download(
                new TourLinkArrayExport(
                    Partnership::with(['proposer', 'parties'])->get()->map(fn ($p) => [
                        $p->id, $p->title, $p->proposer?->name, $p->partnership_type, $p->status_label,
                        $p->parties->count(), optional($p->starts_at)->format('Y-m-d'), optional($p->ends_at)->format('Y-m-d'),
                    ])->all(),
                    ['ID', 'Judul Kemitraan', 'Pengusul', 'Jenis', 'Status', 'Jumlah Pihak', 'Mulai', 'Berakhir'],
                    'Kemitraan Arunika'
                ),
                'tourlink-partnerships.xlsx'
            ),
            'programs' => Excel::download(
                new TourLinkArrayExport(
                    Program::with(['lead', 'allocations'])->get()->map(fn ($pr) => [
                        $pr->id, $pr->title, $pr->lead?->name, $pr->status,
                        (float) $pr->budget_limit,
                        (float) $pr->allocations->sum('allocated_amount'),
                        (float) $pr->allocations->sum('realized_amount'),
                        (float) $pr->allocations->sum('benefit_amount'),
                        $pr->average_progress . '%',
                    ])->all(),
                    ['ID', 'Program', 'Penanggung Jawab', 'Status', 'Pagu Anggaran', 'Dialokasikan', 'Realisasi', 'Total Manfaat', 'Progres'],
                    'Program & Anggaran'
                ),
                'tourlink-programs.xlsx'
            ),
            'dss' => Excel::download(
                new TourLinkArrayExport(
                    DssEvaluation::orderByDesc('wsm_score')->get()->map(fn ($d) => [
                        $d->id, $d->title, $d->urgency_score, $d->impact_score, $d->feasibility_score,
                        $d->inclusivity_score, $d->sustainability_score, $d->resource_availability_score,
                        $d->wsm_score, $d->priority_label,
                    ])->all(),
                    ['ID', 'Alternatif/Program', 'Urgensi', 'Dampak', 'Kelayakan', 'Inklusivitas', 'Keberlanjutan', 'Sumber Daya', 'Skor WSM', 'Prioritas'],
                    'DSS WSM'
                ),
                'tourlink-dss-wsm.xlsx'
            ),
            default => Excel::download(
                new TourLinkArrayExport(
                    collect($networkService->analyze('active')['metrics'])->map(fn ($m) => [
                        $m['stakeholder']->name, $m['stakeholder']->type_label,
                        $m['degree'], $m['weighted_degree'], $m['degree_centrality'],
                        $m['betweenness_centrality'], $m['strategic_score'], $m['is_strategic'] ? 'Strategis' : 'Pendukung',
                    ])->all(),
                    ['Stakeholder', 'Tipe', 'Degree', 'Weighted Degree', 'Degree Centrality', 'Betweenness Centrality', 'Skor Strategis', 'Peran Jejaring'],
                    'Metrik Jejaring'
                ),
                'tourlink-network-metrics.xlsx'
            ),
        };
    }

    public function exportPdf(string $type, AnalyticsService $analyticsService, NetworkAnalysisService $networkService): Response
    {
        $summary = $analyticsService->getDashboardSummary();
        $network = $networkService->analyze('active');
        $partnerships = Partnership::with(['proposer', 'parties.stakeholder'])->get();
        $programs = Program::with(['lead', 'allocations.stakeholder'])->get();
        $policies = Policy::with('owner')->get();
        $risks = Risk::with(['program', 'owner'])->get();
        $decisions = Decision::with(['program', 'decider', 'actionItems.owner'])->latest('date')->get();
        $dssEvaluations = DssEvaluation::orderByDesc('wsm_score')->get();

        $pdf = Pdf::loadView('reports.pdf', compact(
            'type',
            'summary',
            'network',
            'partnerships',
            'programs',
            'policies',
            'risks',
            'decisions',
            'dssEvaluations'
        ))->setPaper('a4', 'portrait');

        return $pdf->download("tourlink-laporan-{$type}.pdf");
    }
}
