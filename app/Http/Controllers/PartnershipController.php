<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\InternalNotification;
use App\Models\Partnership;
use App\Models\PartnershipHistory;
use App\Models\PartnershipParty;
use App\Models\Role;
use App\Models\Stakeholder;
use App\Models\User;
use App\Traits\StoresDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PartnershipController extends Controller
{
    use StoresDocuments;
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Partnership::class);

        $query = Partnership::with(['proposer', 'reviewer', 'parties.stakeholder']);
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('search')) {
            $term = '%' . $request->string('search')->trim() . '%';
            $query->where('title', 'like', $term);
        }

        $partnerships = $query->latest()->paginate(10)->withQueryString();

        return view('partnerships.index', compact('partnerships'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Partnership::class);
        $stakeholders = Stakeholder::where('status', '!=', 'suspended')->orderBy('name')->get();

        return view('partnerships.create', compact('stakeholders'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Partnership::class);

        $data = $request->validate([
            'proposer_id' => ['required', 'exists:stakeholders,id'],
            'title' => ['required', 'string', 'max:255'],
            'mou_number' => ['nullable', 'string', 'max:100'],
            'pks_number' => ['nullable', 'string', 'max:100'],
            'objective' => ['required', 'string'],
            'partnership_type' => ['required', 'in:co_management,co_marketing,supply_chain,conservation,capacity_building,infrastructure'],
            'rights_obligations' => ['required', 'string'],
            'expected_benefits' => ['nullable', 'string'],
            'initial_risks' => ['nullable', 'string'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'partner_ids' => ['required', 'array', 'min:1'],
            'partner_ids.*' => ['exists:stakeholders,id'],
            'relationship_type' => ['required', 'in:co_marketing,supply_chain,conservation,infrastructure,capacity_building,governance'],
            'relationship_strength' => ['required', 'integer', 'min:1', 'max:5'],
            'submit_action' => ['required', 'in:draft,submit'],
            'agreement_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'pks_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ]);

        if ($request->user()->isOperationalPartner() && $request->user()->stakeholder_id) {
            $data['proposer_id'] = $request->user()->stakeholder_id;
        }

        $status = $data['submit_action'] === 'submit' ? Partnership::STATUS_SUBMITTED : Partnership::STATUS_DRAFT;

        $partnership = DB::transaction(function () use ($data, $status, $request) {
            $partnership = Partnership::create([
                'proposer_id' => $data['proposer_id'],
                'title' => $data['title'],
                'mou_number' => $data['mou_number'] ?? null,
                'pks_number' => $data['pks_number'] ?? null,
                'objective' => $data['objective'],
                'partnership_type' => $data['partnership_type'],
                'rights_obligations' => $data['rights_obligations'],
                'expected_benefits' => $data['expected_benefits'] ?? null,
                'initial_risks' => $data['initial_risks'] ?? null,
                'status' => $status,
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
            ]);

            if ($request->hasFile('agreement_file')) {
                $doc = $this->storeAndRecordDocument($request->file('agreement_file'), 'mou', 'MoU: ' . $partnership->title, [
                    'stakeholder_id' => $partnership->proposer_id,
                    'partnership_id' => $partnership->id,
                ], $data['mou_number'] ?? null);
                $partnership->update(['agreement_path' => $doc->file_path]);
            }

            if ($request->hasFile('pks_file')) {
                $pksDoc = $this->storeAndRecordDocument($request->file('pks_file'), 'pks', 'PKS: ' . $partnership->title, [
                    'stakeholder_id' => $partnership->proposer_id,
                    'partnership_id' => $partnership->id,
                ], $data['pks_number'] ?? null);
                $partnership->update(['pks_path' => $pksDoc->file_path]);
            }

            // Proposer wajib tercatat sebagai pihak (sesuai constraint ERD)
            PartnershipParty::create([
                'partnership_id' => $partnership->id,
                'stakeholder_id' => $data['proposer_id'],
                'role_in_partnership' => 'proposer',
                'relationship_type' => $data['relationship_type'],
                'relationship_strength' => $data['relationship_strength'],
                'requires_approval' => true,
                'approval_status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            foreach (array_unique($data['partner_ids']) as $partnerId) {
                if ((int) $partnerId === (int) $data['proposer_id']) {
                    continue;
                }
                PartnershipParty::create([
                    'partnership_id' => $partnership->id,
                    'stakeholder_id' => $partnerId,
                    'role_in_partnership' => 'partner',
                    'relationship_type' => $data['relationship_type'],
                    'relationship_strength' => $data['relationship_strength'],
                    'requires_approval' => true,
                    'approval_status' => 'pending',
                ]);
            }

            PartnershipHistory::create([
                'partnership_id' => $partnership->id,
                'changed_by' => $request->user()->id,
                'action' => $status === Partnership::STATUS_SUBMITTED ? 'submitted' : 'created_draft',
                'from_status' => null,
                'to_status' => $status,
                'notes' => 'Proposal kemitraan dibuat.',
                'created_at' => now(),
            ]);

            return $partnership;
        });

        if ($status === Partnership::STATUS_SUBMITTED) {
            User::whereHas('role', fn ($q) => $q->where('code', Role::DMO))->each(function ($dmoUser) use ($partnership) {
                InternalNotification::create([
                    'user_id' => $dmoUser->id,
                    'title' => 'Proposal Kemitraan Baru',
                    'message' => "Proposal \"{$partnership->title}\" menunggu verifikasi DMO.",
                    'link' => route('partnerships.show', $partnership),
                ]);
            });
        }

        AuditLog::record('partnership.created', 'Partnership', $partnership->id, ['status' => $status]);

        return redirect()->route('partnerships.show', $partnership)->with('success', 'Proposal kemitraan berhasil disimpan.');
    }

    public function show(Partnership $partnership): View
    {
        $this->authorize('view', $partnership);

        $partnership->load(['proposer', 'reviewer', 'parties.stakeholder', 'parties.approver', 'histories.user', 'programs.lead', 'parentPartnership']);

        return view('partnerships.show', compact('partnership'));
    }

    public function edit(Partnership $partnership): View
    {
        $this->authorize('update', $partnership);
        $stakeholders = Stakeholder::where('status', '!=', 'suspended')->orderBy('name')->get();
        $partnership->load('parties');

        return view('partnerships.edit', compact('partnership', 'stakeholders'));
    }

    public function update(Request $request, Partnership $partnership): RedirectResponse
    {
        $this->authorize('update', $partnership);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'mou_number' => ['nullable', 'string', 'max:100'],
            'pks_number' => ['nullable', 'string', 'max:100'],
            'objective' => ['required', 'string'],
            'partnership_type' => ['required', 'in:co_management,co_marketing,supply_chain,conservation,capacity_building,infrastructure'],
            'rights_obligations' => ['required', 'string'],
            'expected_benefits' => ['nullable', 'string'],
            'initial_risks' => ['nullable', 'string'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'resubmit' => ['nullable', 'boolean'],
            'agreement_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'pks_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ]);

        if ($request->hasFile('agreement_file')) {
            $doc = $this->storeAndRecordDocument($request->file('agreement_file'), 'mou', 'MoU: ' . $data['title'], [
                'stakeholder_id' => $partnership->proposer_id,
                'partnership_id' => $partnership->id,
            ], $data['mou_number'] ?? $partnership->mou_number);
            $data['agreement_path'] = $doc->file_path;
        }
        if ($request->hasFile('pks_file')) {
            $pksDoc = $this->storeAndRecordDocument($request->file('pks_file'), 'pks', 'PKS: ' . $data['title'], [
                'stakeholder_id' => $partnership->proposer_id,
                'partnership_id' => $partnership->id,
            ], $data['pks_number'] ?? $partnership->pks_number);
            $data['pks_path'] = $pksDoc->file_path;
        }

        $oldStatus = $partnership->status;
        if ($request->boolean('resubmit') && in_array($oldStatus, [Partnership::STATUS_DRAFT, Partnership::STATUS_REVISION_REQUESTED], true)) {
            $data['status'] = Partnership::STATUS_SUBMITTED;
            $data['revision_count'] = $partnership->revision_count + ($oldStatus === Partnership::STATUS_REVISION_REQUESTED ? 1 : 0);
        }

        $partnership->update($data);

        PartnershipHistory::create([
            'partnership_id' => $partnership->id,
            'changed_by' => $request->user()->id,
            'action' => 'updated',
            'from_status' => $oldStatus,
            'to_status' => $partnership->status,
            'notes' => 'Proposal diperbarui' . ($request->boolean('resubmit') ? ' dan diajukan ulang.' : '.'),
            'created_at' => now(),
        ]);

        AuditLog::record('partnership.updated', 'Partnership', $partnership->id, ['status' => $partnership->status]);

        return redirect()->route('partnerships.show', $partnership)->with('success', 'Proposal kemitraan berhasil diperbarui.');
    }

    public function verify(Request $request, Partnership $partnership): RedirectResponse
    {
        $this->authorize('verify', $partnership);

        $data = $request->validate([
            'decision' => ['required', 'in:approve_verification,request_revision,reject'],
            'review_notes' => ['required', 'string'],
        ]);

        $oldStatus = $partnership->status;
        $newStatus = match ($data['decision']) {
            'approve_verification' => Partnership::STATUS_PENDING_APPROVALS,
            'request_revision' => Partnership::STATUS_REVISION_REQUESTED,
            'reject' => Partnership::STATUS_REJECTED,
        };

        $partnership->update([
            'status' => $newStatus,
            'reviewed_by' => $request->user()->id,
            'review_notes' => $data['review_notes'],
        ]);

        PartnershipHistory::create([
            'partnership_id' => $partnership->id,
            'changed_by' => $request->user()->id,
            'action' => $data['decision'],
            'from_status' => $oldStatus,
            'to_status' => $newStatus,
            'notes' => $data['review_notes'],
            'created_at' => now(),
        ]);

        AuditLog::record('partnership.verified', 'Partnership', $partnership->id, ['decision' => $data['decision'], 'status' => $newStatus]);

        return back()->with('success', 'Hasil verifikasi DMO berhasil dicatat.');
    }

    public function approveParty(Request $request, Partnership $partnership): RedirectResponse
    {
        $this->authorize('approveParty', $partnership);

        $data = $request->validate([
            'party_id' => ['required', 'exists:partnership_parties,id'],
            'approval_status' => ['required', 'in:approved,rejected,revision_requested'],
            'notes' => ['nullable', 'string'],
        ]);

        $party = PartnershipParty::where('partnership_id', $partnership->id)->findOrFail($data['party_id']);
        $user = $request->user();

        if (! $user->isAdmin() && $user->stakeholder_id !== $party->stakeholder_id) {
            abort(403, 'Anda hanya dapat memberikan persetujuan atas nama organisasi Anda sendiri.');
        }

        $party->update([
            'approval_status' => $data['approval_status'],
            'approved_by' => $user->id,
            'approved_at' => now(),
            'notes' => $data['notes'] ?? null,
        ]);

        $oldStatus = $partnership->status;
        if ($data['approval_status'] === 'rejected') {
            $partnership->update(['status' => Partnership::STATUS_REJECTED]);
        } elseif ($data['approval_status'] === 'revision_requested') {
            $partnership->update(['status' => Partnership::STATUS_REVISION_REQUESTED]);
        } elseif ($partnership->allRequiredPartiesApproved()) {
            $partnership->update(['status' => Partnership::STATUS_ACTIVE]);
        }

        PartnershipHistory::create([
            'partnership_id' => $partnership->id,
            'changed_by' => $user->id,
            'action' => 'party_' . $data['approval_status'],
            'from_status' => $oldStatus,
            'to_status' => $partnership->status,
            'notes' => $party->stakeholder->name . ': ' . ($data['notes'] ?? $data['approval_status']),
            'created_at' => now(),
        ]);

        AuditLog::record('partnership.party_decision', 'Partnership', $partnership->id, [
            'party_id' => $party->id,
            'approval_status' => $data['approval_status'],
            'partnership_status' => $partnership->status,
        ]);

        return back()->with('success', 'Keputusan persetujuan pihak berhasil direkam.');
    }

    public function renew(Request $request, Partnership $partnership): RedirectResponse
    {
        $this->authorize('renew', $partnership);

        $data = $request->validate([
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'notes' => ['nullable', 'string'],
        ]);

        $renewal = DB::transaction(function () use ($partnership, $data, $request) {
            $copy = Partnership::create([
                'proposer_id' => $partnership->proposer_id,
                'parent_partnership_id' => $partnership->id,
                'title' => $partnership->title . ' (Perpanjangan)',
                'objective' => $partnership->objective,
                'partnership_type' => $partnership->partnership_type,
                'rights_obligations' => $partnership->rights_obligations,
                'expected_benefits' => $partnership->expected_benefits,
                'initial_risks' => $partnership->initial_risks,
                'status' => Partnership::STATUS_SUBMITTED,
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
            ]);

            foreach ($partnership->parties as $party) {
                PartnershipParty::create([
                    'partnership_id' => $copy->id,
                    'stakeholder_id' => $party->stakeholder_id,
                    'role_in_partnership' => $party->role_in_partnership,
                    'relationship_type' => $party->relationship_type,
                    'relationship_strength' => $party->relationship_strength,
                    'requires_approval' => $party->requires_approval,
                    'approval_status' => $party->stakeholder_id === $partnership->proposer_id ? 'approved' : 'pending',
                    'approved_by' => $party->stakeholder_id === $partnership->proposer_id ? $request->user()->id : null,
                    'approved_at' => $party->stakeholder_id === $partnership->proposer_id ? now() : null,
                ]);
            }

            PartnershipHistory::create([
                'partnership_id' => $copy->id,
                'changed_by' => $request->user()->id,
                'action' => 'renewed',
                'from_status' => null,
                'to_status' => Partnership::STATUS_SUBMITTED,
                'notes' => $data['notes'] ?? "Perpanjangan dari kemitraan #{$partnership->id}.",
                'created_at' => now(),
            ]);

            return $copy;
        });

        AuditLog::record('partnership.renewed', 'Partnership', $renewal->id, ['parent_id' => $partnership->id]);

        return redirect()->route('partnerships.show', $renewal)->with('success', 'Usulan perpanjangan kemitraan berhasil dibuat.');
    }
}
