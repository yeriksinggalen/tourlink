<?php

namespace App\Http\Controllers;

use App\Models\Allocation;
use App\Models\AuditLog;
use App\Models\Partnership;
use App\Models\Policy;
use App\Models\Program;
use App\Models\ProgressUpdate;
use App\Models\Stakeholder;
use App\Services\AnalyticsService;
use App\Traits\StoresDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgramController extends Controller
{
    use StoresDocuments;
    public function index(): View
    {
        $this->authorize('viewAny', Program::class);

        $programs = Program::with(['partnership', 'policy', 'lead', 'allocations.latestProgress', 'risks'])
            ->latest()
            ->paginate(10);

        $activePartnerships = Partnership::where('status', Partnership::STATUS_ACTIVE)->orderBy('title')->get();
        $policies = Policy::where('status', 'active')->orderBy('title')->get();
        $stakeholders = Stakeholder::where('status', 'verified')->orderBy('name')->get();

        return view('programs.index', compact('programs', 'activePartnerships', 'policies', 'stakeholders'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Program::class);

        $data = $request->validate([
            'partnership_id' => ['required', 'exists:partnerships,id'],
            'policy_id' => ['nullable', 'exists:policies,id'],
            'lead_id' => ['required', 'exists:stakeholders,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'target' => ['required', 'string', 'max:255'],
            'starts_at' => ['nullable', 'date'],
            'due_at' => ['required', 'date'],
            'budget_limit' => ['required', 'numeric', 'min:0'],
            'pks_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'poster_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,pdf', 'max:10240'],
        ]);

        $partnership = Partnership::findOrFail($data['partnership_id']);
        if ($partnership->status !== Partnership::STATUS_ACTIVE) {
            return back()->withErrors(['partnership_id' => 'Program hanya dapat dibuat untuk kemitraan yang berstatus Aktif.'])->withInput();
        }

        $data['status'] = 'active';
        $program = Program::create(collect($data)->except(['pks_file', 'poster_file'])->all());

        if ($request->hasFile('pks_file')) {
            $pksDoc = $this->storeAndRecordDocument($request->file('pks_file'), 'pks', 'PKS: ' . $program->title, [
                'stakeholder_id' => $program->lead_id,
                'partnership_id' => $program->partnership_id,
                'program_id' => $program->id,
            ]);
            $program->update(['pks_path' => $pksDoc->file_path]);
        }

        if ($request->hasFile('poster_file')) {
            $posterDoc = $this->storeAndRecordDocument($request->file('poster_file'), 'poster', 'Poster Kegiatan: ' . $program->title, [
                'stakeholder_id' => $program->lead_id,
                'program_id' => $program->id,
            ]);
            $program->update(['poster_path' => $posterDoc->file_path]);
        }

        AuditLog::record('program.created', 'Program', $program->id, ['title' => $program->title]);

        return redirect()->route('programs.show', $program)->with('success', 'Program kolaborasi berhasil dibuat.');
    }

    public function show(Program $program): View
    {
        $this->authorize('view', $program);

        $program->load([
            'partnership.parties.stakeholder',
            'policy',
            'lead',
            'allocations.stakeholder',
            'allocations.progressUpdates.submitter',
            'risks.owner',
            'assessments.scores.indicator',
            'decisions.actionItems.owner',
        ]);

        $stakeholders = Stakeholder::where('status', 'verified')->orderBy('name')->get();

        return view('programs.show', compact('program', 'stakeholders'));
    }

    public function update(Request $request, Program $program): RedirectResponse
    {
        $this->authorize('update', $program);

        $data = $request->validate([
            'status' => ['required', 'in:planned,active,completed,on_hold,cancelled'],
            'budget_limit' => ['required', 'numeric', 'min:0'],
            'output_summary' => ['nullable', 'string'],
            'outcome_summary' => ['nullable', 'string'],
            'pks_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'poster_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,pdf', 'max:10240'],
        ]);

        if ($request->hasFile('pks_file')) {
            $pksDoc = $this->storeAndRecordDocument($request->file('pks_file'), 'pks', 'PKS: ' . $program->title, [
                'stakeholder_id' => $program->lead_id,
                'partnership_id' => $program->partnership_id,
                'program_id' => $program->id,
            ]);
            $data['pks_path'] = $pksDoc->file_path;
        }
        if ($request->hasFile('poster_file')) {
            $posterDoc = $this->storeAndRecordDocument($request->file('poster_file'), 'poster', 'Poster Kegiatan: ' . $program->title, [
                'stakeholder_id' => $program->lead_id,
                'program_id' => $program->id,
            ]);
            $data['poster_path'] = $posterDoc->file_path;
        }

        $program->update(collect($data)->except(['pks_file', 'poster_file'])->all());
        AuditLog::record('program.updated', 'Program', $program->id, ['status' => $data['status']]);

        return back()->with('success', 'Data program dan evaluasi output/outcome diperbarui.');
    }

    public function storeAllocation(Request $request, Program $program): RedirectResponse
    {
        $this->authorize('manageAllocations', $program);

        $data = $request->validate([
            'stakeholder_id' => ['required', 'exists:stakeholders,id'],
            'resource_type' => ['required', 'in:budget,in_kind,human_resource,facility'],
            'contribution_description' => ['required', 'string', 'max:255'],
            'requested_amount' => ['required', 'numeric', 'min:0'],
            'allocated_amount' => ['required', 'numeric', 'min:0'],
            'realized_amount' => ['nullable', 'numeric', 'min:0'],
            'benefit_amount' => ['nullable', 'numeric', 'min:0'],
            'benefit_notes' => ['nullable', 'string'],
        ]);

        $existingOtherSum = (float) $program->allocations()
            ->where('stakeholder_id', '!=', $data['stakeholder_id'])
            ->sum('allocated_amount');

        if (($existingOtherSum + (float) $data['allocated_amount']) > (float) $program->budget_limit) {
            return back()->withErrors([
                'allocated_amount' => 'Total alokasi anggaran tidak boleh melebihi batas pagu program (Rp ' . number_format((float) $program->budget_limit, 0, ',', '.') . ').',
            ])->withInput();
        }

        $realized = (float) ($data['realized_amount'] ?? 0);
        if ($realized > (float) $data['allocated_amount']) {
            return back()->withErrors([
                'realized_amount' => 'Realisasi tidak boleh melebihi jumlah yang dialokasikan tanpa revisi anggaran.',
            ])->withInput();
        }

        $allocation = Allocation::updateOrCreate(
            ['program_id' => $program->id, 'stakeholder_id' => $data['stakeholder_id']],
            [
                'resource_type' => $data['resource_type'],
                'contribution_description' => $data['contribution_description'],
                'requested_amount' => $data['requested_amount'],
                'allocated_amount' => $data['allocated_amount'],
                'realized_amount' => $realized,
                'benefit_amount' => $data['benefit_amount'] ?? 0,
                'benefit_notes' => $data['benefit_notes'] ?? null,
            ]
        );

        AuditLog::record('allocation.saved', 'Allocation', $allocation->id, ['program_id' => $program->id]);

        return back()->with('success', 'Alokasi sumber daya & manfaat mitra berhasil disimpan.');
    }

    public function storeProgress(Request $request, Program $program): RedirectResponse
    {
        $this->authorize('submitProgress', $program);

        $data = $request->validate([
            'allocation_id' => ['required', 'exists:allocations,id'],
            'reported_at' => ['required', 'date'],
            'progress_pct' => ['required', 'integer', 'min:0', 'max:100'],
            'realized_amount' => ['nullable', 'numeric', 'min:0'],
            'benefit_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['required', 'string'],
            'evidence_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,xlsx,docx', 'max:5120'],
        ]);

        $allocation = Allocation::where('program_id', $program->id)->findOrFail($data['allocation_id']);
        $user = $request->user();

        if ($user->isOperationalPartner() && $user->stakeholder_id !== $allocation->stakeholder_id && $user->stakeholder_id !== $program->lead_id) {
            abort(403, 'Anda hanya dapat melaporkan progres alokasi organisasi Anda.');
        }

        if (isset($data['realized_amount']) && (float) $data['realized_amount'] > (float) $allocation->allocated_amount) {
            return back()->withErrors(['realized_amount' => 'Realisasi tidak boleh melebihi alokasi anggaran mitra.']);
        }

        $evidencePath = null;
        if ($request->hasFile('evidence_file')) {
            $evDoc = $this->storeAndRecordDocument($request->file('evidence_file'), 'bukti_kegiatan', 'Bukti Progres: ' . $program->title, [
                'stakeholder_id' => $allocation->stakeholder_id,
                'program_id' => $program->id,
            ], null, $data['notes']);
            $evidencePath = $evDoc->file_path;
        }

        $update = ProgressUpdate::create([
            'allocation_id' => $allocation->id,
            'submitted_by' => $user->id,
            'reported_at' => $data['reported_at'],
            'progress_pct' => $data['progress_pct'],
            'notes' => $data['notes'],
            'evidence_path' => $evidencePath,
            'validation_status' => $user->hasRole(['admin', 'dmo']) ? 'validated' : 'pending',
            'validated_by' => $user->hasRole(['admin', 'dmo']) ? $user->id : null,
            'validated_at' => $user->hasRole(['admin', 'dmo']) ? now() : null,
        ]);

        if (isset($data['realized_amount']) || isset($data['benefit_amount'])) {
            $allocation->update([
                'realized_amount' => $data['realized_amount'] ?? $allocation->realized_amount,
                'benefit_amount' => $data['benefit_amount'] ?? $allocation->benefit_amount,
            ]);
        }

        AuditLog::record('progress.submitted', 'ProgressUpdate', $update->id, ['program_id' => $program->id, 'pct' => $data['progress_pct']]);

        return back()->with('success', 'Laporan progres & bukti pelaksanaan berhasil dicatat.');
    }

    public function validateProgress(Request $request, ProgressUpdate $progressUpdate): RedirectResponse
    {
        $this->authorize('validateProgress', $progressUpdate->allocation->program);

        $status = $request->validate(['validation_status' => ['required', 'in:validated,rejected']])['validation_status'];
        $progressUpdate->update([
            'validation_status' => $status,
            'validated_by' => $request->user()->id,
            'validated_at' => now(),
        ]);

        AuditLog::record('progress.validated', 'ProgressUpdate', $progressUpdate->id, ['status' => $status]);

        return back()->with('success', 'Status validasi progres diperbarui.');
    }

    public function resources(AnalyticsService $analyticsService): View
    {
        $this->authorize('viewAny', Program::class);
        $summary = $analyticsService->getDashboardSummary();
        $allocations = Allocation::with(['program', 'stakeholder'])->get();

        return view('programs.resources', compact('summary', 'allocations'));
    }
}
