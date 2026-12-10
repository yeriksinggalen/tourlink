<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Policy;
use App\Models\Stakeholder;
use App\Services\NetworkAnalysisService;
use App\Traits\StoresDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PolicyController extends Controller
{
    use StoresDocuments;
    public function index(NetworkAnalysisService $networkService): View
    {
        $this->authorize('viewAny', Policy::class);

        $policies = Policy::with(['owner', 'programs'])->latest()->get();
        $owners = Stakeholder::whereIn('type', ['pemda', 'dmo'])->orderBy('name')->get();
        $network = $networkService->analyze('active');

        $avgGov = [
            'governance' => round((float) $policies->avg('governance_score'), 1),
            'accountability' => round((float) $policies->avg('accountability_score'), 1),
            'adaptive' => round((float) $policies->avg('adaptive_score'), 1),
            'resilience' => round((float) $policies->avg('resilience_score'), 1),
        ];

        return view('policies.index', compact('policies', 'owners', 'network', 'avgGov'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Policy::class);

        $data = $request->validate([
            'owner_id' => ['required', 'exists:stakeholders,id'],
            'title' => ['required', 'string', 'max:255'],
            'reference' => ['required', 'string', 'max:120'],
            'category' => ['required', 'in:regulation,guideline,zoning,chse_standard,budget_policy'],
            'summary' => ['required', 'string'],
            'effective_at' => ['required', 'date'],
            'implementation_status' => ['required', 'in:planned,in_progress,implemented,needs_review'],
            'gap_analysis' => ['nullable', 'string'],
            'governance_score' => ['required', 'integer', 'min:0', 'max:100'],
            'accountability_score' => ['required', 'integer', 'min:0', 'max:100'],
            'adaptive_score' => ['required', 'integer', 'min:0', 'max:100'],
            'resilience_score' => ['required', 'integer', 'min:0', 'max:100'],
            'document_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ]);

        $data['status'] = 'active';
        $policy = Policy::create(collect($data)->except('document_file')->all());

        if ($request->hasFile('document_file')) {
            $doc = $this->storeAndRecordDocument($request->file('document_file'), 'kebijakan', $policy->title, [
                'stakeholder_id' => $policy->owner_id,
                'policy_id' => $policy->id,
            ], $policy->reference, $policy->summary);
            $policy->update(['document_path' => $doc->file_path]);
        }
        AuditLog::record('policy.created', 'Policy', $policy->id, ['reference' => $policy->reference]);

        return back()->with('success', 'Dokumen kebijakan dan tata kelola berhasil ditambahkan.');
    }

    public function update(Request $request, Policy $policy): RedirectResponse
    {
        $this->authorize('update', $policy);

        $data = $request->validate([
            'implementation_status' => ['required', 'in:planned,in_progress,implemented,needs_review'],
            'status' => ['required', 'in:draft,active,archived'],
            'gap_analysis' => ['nullable', 'string'],
            'governance_score' => ['required', 'integer', 'min:0', 'max:100'],
            'accountability_score' => ['required', 'integer', 'min:0', 'max:100'],
            'adaptive_score' => ['required', 'integer', 'min:0', 'max:100'],
            'resilience_score' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $policy->update($data);
        AuditLog::record('policy.updated', 'Policy', $policy->id, ['status' => $data['status']]);

        return back()->with('success', 'Evaluasi implementasi & gap kebijakan berhasil diperbarui.');
    }
}
