<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Stakeholder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StakeholderController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Stakeholder::class);

        $query = Stakeholder::query();
        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('search')) {
            $term = '%' . $request->string('search')->trim() . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('address', 'like', $term));
        }

        $stakeholders = $query->orderByDesc('power_score')->paginate(12)->withQueryString();
        $allStakeholders = Stakeholder::orderBy('name')->get();

        return view('stakeholders.index', compact('stakeholders', 'allStakeholders'));
    }

    public function create(): View
    {
        $this->authorize('create', Stakeholder::class);

        return view('stakeholders.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Stakeholder::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:pemda,dmo,pokdarwis,umkm,operator_tur,homestay,mitra_lain'],
            'classification' => ['required', 'in:regulator,coordinator,community,operational,strategic'],
            'contact' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'capacity_score' => ['required', 'integer', 'min:1', 'max:100'],
            'interest_score' => ['required', 'integer', 'min:1', 'max:100'],
            'power_score' => ['required', 'integer', 'min:1', 'max:100'],
            'chse_readiness_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string'],
        ]);

        $data['status'] = $request->user()->can('verify', Stakeholder::class) ? 'verified' : 'pending';
        if ($data['status'] === 'verified') {
            $data['verified_by'] = $request->user()->id;
            $data['verified_at'] = now();
        }

        $stakeholder = Stakeholder::create($data);
        AuditLog::record('stakeholder.created', 'Stakeholder', $stakeholder->id, ['name' => $stakeholder->name]);

        return redirect()->route('stakeholders.show', $stakeholder)->with('success', 'Stakeholder berhasil didaftarkan.');
    }

    public function show(Stakeholder $stakeholder): View
    {
        $this->authorize('view', $stakeholder);

        $stakeholder->load([
            'proposedPartnerships',
            'partnershipParties.partnership',
            'ledPrograms',
            'allocations.program',
            'risks.program',
            'assessments.program',
        ]);

        return view('stakeholders.show', compact('stakeholder'));
    }

    public function edit(Stakeholder $stakeholder): View
    {
        $this->authorize('update', $stakeholder);

        return view('stakeholders.edit', compact('stakeholder'));
    }

    public function update(Request $request, Stakeholder $stakeholder): RedirectResponse
    {
        $this->authorize('update', $stakeholder);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'contact' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'chse_readiness_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];

        if ($request->user()->can('verify', $stakeholder)) {
            $rules['type'] = ['required', 'in:pemda,dmo,pokdarwis,umkm,operator_tur,homestay,mitra_lain'];
            $rules['classification'] = ['required', 'in:regulator,coordinator,community,operational,strategic'];
            $rules['capacity_score'] = ['required', 'integer', 'min:1', 'max:100'];
            $rules['interest_score'] = ['required', 'integer', 'min:1', 'max:100'];
            $rules['power_score'] = ['required', 'integer', 'min:1', 'max:100'];
            $rules['status'] = ['required', 'in:pending,verified,suspended'];
        }

        $data = $request->validate($rules);
        $stakeholder->update($data);

        AuditLog::record('stakeholder.updated', 'Stakeholder', $stakeholder->id, ['name' => $stakeholder->name]);

        return redirect()->route('stakeholders.show', $stakeholder)->with('success', 'Profil stakeholder berhasil diperbarui.');
    }

    public function verify(Request $request, Stakeholder $stakeholder): RedirectResponse
    {
        $this->authorize('verify', $stakeholder);

        $status = $request->validate(['status' => ['required', 'in:verified,suspended']])['status'];
        $stakeholder->update([
            'status' => $status,
            'verified_by' => $request->user()->id,
            'verified_at' => $status === 'verified' ? now() : null,
        ]);

        AuditLog::record('stakeholder.verified', 'Stakeholder', $stakeholder->id, ['status' => $status]);

        return back()->with('success', "Status verifikasi stakeholder diperbarui menjadi {$status}.");
    }
}
