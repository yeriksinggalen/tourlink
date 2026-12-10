<?php

namespace App\Http\Controllers;

use App\Models\ActionItem;
use App\Models\AuditLog;
use App\Models\Decision;
use App\Models\DssEvaluation;
use App\Models\Partnership;
use App\Models\Program;
use App\Models\Stakeholder;
use App\Models\SystemSetting;
use App\Services\AnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DssController extends Controller
{
    public function index(AnalyticsService $analyticsService): View
    {
        $evaluations = DssEvaluation::with(['partnership', 'program', 'evaluator'])
            ->orderByDesc('wsm_score')
            ->get();

        $decisions = Decision::with(['program', 'decider', 'actionItems.owner'])
            ->latest('date')
            ->get();

        $programs = Program::with(['partnership', 'assessments.scores', 'risks', 'allocations.latestProgress'])->get();
        $programReadiness = $programs->mapWithKeys(fn ($p) => [$p->id => $analyticsService->computeProgramReadiness($p)]);

        $partnerships = Partnership::orderBy('title')->get();
        $stakeholders = Stakeholder::where('status', 'verified')->orderBy('name')->get();
        $weights = SystemSetting::getJson('dss_weights', [
            'urgency' => 0.20,
            'impact' => 0.25,
            'feasibility' => 0.15,
            'inclusivity' => 0.15,
            'sustainability' => 0.15,
            'resource_availability' => 0.10,
        ]);

        return view('dss.index', compact(
            'evaluations',
            'decisions',
            'programs',
            'programReadiness',
            'partnerships',
            'stakeholders',
            'weights'
        ));
    }

    public function storeWsm(Request $request, AnalyticsService $analyticsService): RedirectResponse
    {
        $this->authorize('create', Decision::class);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'partnership_id' => ['nullable', 'exists:partnerships,id'],
            'program_id' => ['nullable', 'exists:programs,id'],
            'urgency_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'impact_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'feasibility_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'inclusivity_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'sustainability_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'resource_availability_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);

        $calc = $analyticsService->computeWsmScore([
            'urgency' => $data['urgency_score'],
            'impact' => $data['impact_score'],
            'feasibility' => $data['feasibility_score'],
            'inclusivity' => $data['inclusivity_score'],
            'sustainability' => $data['sustainability_score'],
            'resource_availability' => $data['resource_availability_score'],
        ]);

        $eval = DssEvaluation::create([
            'partnership_id' => $data['partnership_id'] ?? null,
            'program_id' => $data['program_id'] ?? null,
            'evaluated_by' => $request->user()->id,
            'title' => $data['title'],
            'urgency_score' => $data['urgency_score'],
            'impact_score' => $data['impact_score'],
            'feasibility_score' => $data['feasibility_score'],
            'inclusivity_score' => $data['inclusivity_score'],
            'sustainability_score' => $data['sustainability_score'],
            'resource_availability_score' => $data['resource_availability_score'],
            'weights_snapshot' => $calc['weights'],
            'wsm_score' => $calc['wsm_score'],
            'priority_label' => $calc['priority_label'],
            'notes' => $data['notes'] ?? null,
        ]);

        AuditLog::record('dss.wsm_evaluated', 'DssEvaluation', $eval->id, ['wsm_score' => $calc['wsm_score']]);

        return back()->with('success', "Skor Weighted Sum Model (WSM) berhasil dihitung: {$calc['wsm_score']} ({$calc['priority_label']}).");
    }

    public function storeDecision(Request $request, AnalyticsService $analyticsService): RedirectResponse
    {
        $this->authorize('create', Decision::class);

        $data = $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'outcome' => ['required', 'in:continue_expand,fix_action_plan,redesign'],
            'rationale' => ['required', 'string'],
            'date' => ['required', 'date'],
            'action_owner_id' => ['required', 'exists:stakeholders,id'],
            'action_description' => ['required', 'string'],
            'action_due_at' => ['required', 'date'],
            'action_target' => ['nullable', 'string', 'max:255'],
        ]);

        $program = Program::findOrFail($data['program_id']);
        $readiness = $analyticsService->computeProgramReadiness($program);
        $latestWsm = DssEvaluation::where('program_id', $program->id)->latest()->first();

        $decision = DB::transaction(function () use ($data, $program, $readiness, $latestWsm, $request) {
            $decision = Decision::create([
                'program_id' => $program->id,
                'decided_by' => $request->user()->id,
                'readiness_score' => $readiness['readiness_score'],
                'dss_wsm_score' => $latestWsm?->wsm_score,
                'outcome' => $data['outcome'],
                'threshold_snapshot' => $readiness['thresholds'],
                'dss_criteria_snapshot' => $latestWsm ? [
                    'urgency' => $latestWsm->urgency_score,
                    'impact' => $latestWsm->impact_score,
                    'feasibility' => $latestWsm->feasibility_score,
                    'inclusivity' => $latestWsm->inclusivity_score,
                    'sustainability' => $latestWsm->sustainability_score,
                    'resource_availability' => $latestWsm->resource_availability_score,
                ] : null,
                'rationale' => $data['rationale'],
                'date' => $data['date'],
            ]);

            ActionItem::create([
                'decision_id' => $decision->id,
                'owner_id' => $data['action_owner_id'],
                'description' => $data['action_description'],
                'due_at' => $data['action_due_at'],
                'status' => 'pending',
                'target' => $data['action_target'] ?? null,
            ]);

            return $decision;
        });

        AuditLog::record('decision.recorded', 'Decision', $decision->id, ['outcome' => $decision->outcome, 'readiness' => $decision->readiness_score]);

        return back()->with('success', 'Keputusan Readiness Gate dan rencana tindak lanjut berhasil disimpan.');
    }

    public function updateActionItem(Request $request, ActionItem $actionItem): RedirectResponse
    {
        $this->authorize('updateActionItem', $actionItem);

        $data = $request->validate([
            'status' => ['required', 'in:pending,in_progress,completed,overdue'],
            'evidence_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,docx,xlsx', 'max:5120'],
        ]);

        if ($request->hasFile('evidence_file')) {
            $data['evidence_path'] = $request->file('evidence_file')->store('evidences', 'public');
        }

        $actionItem->update([
            'status' => $data['status'],
            'evidence_path' => $data['evidence_path'] ?? $actionItem->evidence_path,
        ]);

        AuditLog::record('action_item.updated', 'ActionItem', $actionItem->id, ['status' => $data['status']]);

        return back()->with('success', 'Status tindak lanjut berhasil diperbarui.');
    }
}
