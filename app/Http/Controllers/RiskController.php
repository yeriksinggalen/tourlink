<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Program;
use App\Models\Risk;
use App\Models\Stakeholder;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiskController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Risk::class);

        $risks = Risk::with(['program', 'owner'])->latest()->get();
        $programs = Program::orderBy('title')->get();
        $stakeholders = Stakeholder::where('status', 'verified')->orderBy('name')->get();
        $highThreshold = (int) SystemSetting::getValue('risk_threshold_high', 15);
        $mediumThreshold = (int) SystemSetting::getValue('risk_threshold_medium', 8);

        // 5x5 Risk Matrix counts [impact 5..1][likelihood 1..5]
        $matrix = [];
        for ($imp = 5; $imp >= 1; $imp--) {
            for ($lik = 1; $lik <= 5; $lik++) {
                $matrix[$imp][$lik] = $risks->filter(fn ($r) => $r->impact === $imp && $r->likelihood === $lik)->count();
            }
        }

        return view('risks.index', compact('risks', 'programs', 'stakeholders', 'highThreshold', 'mediumThreshold', 'matrix'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Risk::class);

        $data = $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'owner_id' => ['required', 'exists:stakeholders,id'],
            'category' => ['required', 'in:social,environmental,operational,financial,governance'],
            'description' => ['required', 'string'],
            'likelihood' => ['required', 'integer', 'min:1', 'max:5'],
            'impact' => ['required', 'integer', 'min:1', 'max:5'],
            'mitigation' => ['required', 'string'],
        ]);

        if ($request->user()->isOperationalPartner() && $request->user()->stakeholder_id) {
            $data['owner_id'] = $request->user()->stakeholder_id;
        }

        $data['status'] = 'open';
        $risk = Risk::create($data);
        AuditLog::record('risk.created', 'Risk', $risk->id, ['score' => $risk->risk_score]);

        return back()->with('success', 'Risiko kemitraan berhasil dicatat (Skor: ' . $risk->risk_score . ').');
    }

    public function update(Request $request, Risk $risk): RedirectResponse
    {
        $this->authorize('update', $risk);

        $data = $request->validate([
            'mitigation' => ['required', 'string'],
            'residual_likelihood' => ['nullable', 'integer', 'min:1', 'max:5'],
            'residual_impact' => ['nullable', 'integer', 'min:1', 'max:5'],
            'status' => ['required', 'in:open,mitigating,monitored,closed'],
        ]);

        $risk->update($data);
        AuditLog::record('risk.updated', 'Risk', $risk->id, ['status' => $data['status']]);

        return back()->with('success', 'Mitigasi & residual risk berhasil diperbarui.');
    }
}
