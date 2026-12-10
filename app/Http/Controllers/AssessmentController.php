<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\AuditLog;
use App\Models\Indicator;
use App\Models\Program;
use App\Models\Stakeholder;
use App\Services\AnalyticsService;
use App\Traits\StoresDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    use StoresDocuments;
    public function index(Request $request, AnalyticsService $analyticsService): View
    {
        $this->authorize('viewAny', Assessment::class);

        $tab = $request->get('tab', 'performance');
        $summary = $analyticsService->getDashboardSummary();
        $assessments = Assessment::with(['program', 'stakeholder', 'assessor', 'scores.indicator'])
            ->latest()
            ->get();
        $indicators = Indicator::where('active', true)->orderBy('module_group')->orderBy('code')->get();
        $programs = Program::orderBy('title')->get();
        $stakeholders = Stakeholder::where('status', 'verified')->orderBy('name')->get();

        return view('assessments.index', compact('tab', 'summary', 'assessments', 'indicators', 'programs', 'stakeholders'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Assessment::class);

        $data = $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'stakeholder_id' => ['required', 'exists:stakeholders,id'],
            'assessment_type' => ['required', 'in:KPI,TBL,CHSE,COMPREHENSIVE'],
            'period' => ['required', 'string', 'max:40'],
            'summary_notes' => ['nullable', 'string'],
            'evidence_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,xlsx,docx', 'max:10240'],
            'scores' => ['required', 'array', 'min:1'],
            'scores.*.observed_value' => ['required', 'numeric', 'min:0'],
            'scores.*.normalized_score' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        if ($request->user()->isOperationalPartner() && $request->user()->stakeholder_id) {
            $data['stakeholder_id'] = $request->user()->stakeholder_id;
        }

        $evidencePath = null;
        if ($request->hasFile('evidence_file')) {
            $doc = $this->storeAndRecordDocument($request->file('evidence_file'), 'bukti_kegiatan', 'Bukti Evaluasi ' . $data['assessment_type'] . ' (' . $data['period'] . ')', [
                'stakeholder_id' => $data['stakeholder_id'],
                'program_id' => $data['program_id'],
            ]);
            $evidencePath = $doc->file_path;
        }

        $assessment = DB::transaction(function () use ($data, $evidencePath, $request) {
            $assessment = Assessment::create([
                'program_id' => $data['program_id'],
                'stakeholder_id' => $data['stakeholder_id'],
                'assessor_id' => $request->user()->id,
                'assessment_type' => $data['assessment_type'],
                'period' => $data['period'],
                'status' => $request->user()->hasRole(['admin', 'dmo', 'pemda']) ? 'verified' : 'submitted',
                'summary_notes' => $data['summary_notes'] ?? null,
                'evidence_path' => $evidencePath,
            ]);

            $indicatorIds = array_keys($data['scores']);
            $indicators = Indicator::whereIn('id', $indicatorIds)->get()->keyBy('id');

            foreach ($data['scores'] as $indicatorId => $scoreData) {
                $ind = $indicators->get($indicatorId);
                if (! $ind) {
                    continue;
                }
                AssessmentScore::create([
                    'assessment_id' => $assessment->id,
                    'indicator_id' => $ind->id,
                    'observed_value' => $scoreData['observed_value'],
                    'normalized_score' => $scoreData['normalized_score'],
                    'target_snapshot' => $ind->target,
                    'weight_snapshot' => $ind->weight,
                ]);
            }

            // Update stakeholder CHSE readiness average if CHSE/COMPREHENSIVE
            if (in_array($data['assessment_type'], ['CHSE', 'COMPREHENSIVE'], true)) {
                $chseAvg = AssessmentScore::where('assessment_id', $assessment->id)
                    ->whereHas('indicator', fn ($q) => $q->where('module_group', 'CHSE'))
                    ->avg('normalized_score');
                if ($chseAvg !== null) {
                    Stakeholder::where('id', $data['stakeholder_id'])->update([
                        'chse_readiness_score' => round((float) $chseAvg, 2),
                    ]);
                }
            }

            return $assessment;
        });

        AuditLog::record('assessment.created', 'Assessment', $assessment->id, [
            'type' => $assessment->assessment_type,
            'weighted_index' => $assessment->weighted_index,
        ]);

        return redirect()->route('assessments.index', ['tab' => strtolower($data['assessment_type']) === 'tbl' ? 'sustainability' : (strtolower($data['assessment_type']) === 'chse' ? 'chse' : 'performance')])
            ->with('success', 'Evaluasi & skor indikator berhasil disimpan.');
    }

    public function verify(Request $request, Assessment $assessment): RedirectResponse
    {
        $this->authorize('verify', $assessment);

        $assessment->update(['status' => 'verified']);
        AuditLog::record('assessment.verified', 'Assessment', $assessment->id);

        return back()->with('success', 'Hasil evaluasi berhasil diverifikasi.');
    }
}
