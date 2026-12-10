@extends('layouts.app')

@section('title', 'Ajukan Proposal Kemitraan')
@section('page-title', 'Pengajuan Proposal Kemitraan Baru')
@section('page-subtitle', 'Sesuai Flowchart & Activity Diagram: Proposal -> Verifikasi DMO -> Persetujuan Multipihak -> Aktif')

@section('content')
<div class="tl-card p-4">
    <form method="POST" action="{{ route('partnerships.store') }}" enctype="multipart/form-data" class="row g-3">
        @csrf
        <div class="col-md-6">
            <label class="form-label fw-semibold">Judul Proposal Kemitraan</label>
            <input type="text" name="title" value="{{ old('title') }}" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Nomor MoU (Opsional)</label>
            <input type="text" name="mou_number" value="{{ old('mou_number') }}" class="form-control" placeholder="MOU/.../ARUNIKA/2026">
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Nomor PKS (Opsional)</label>
            <input type="text" name="pks_number" value="{{ old('pks_number') }}" class="form-control" placeholder="PKS/.../ARUNIKA/2026">
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">Pengusul (Proposer)</label>
            <select name="proposer_id" class="form-select" required>
                @foreach($stakeholders as $s)
                    <option value="{{ $s->id }}" @selected(old('proposer_id', auth()->user()->stakeholder_id) == $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">Jenis Kemitraan</label>
            <select name="partnership_type" class="form-select" required>
                @foreach(['co_management'=>'Co-Management Destinasi','co_marketing'=>'Co-Marketing Paket','supply_chain'=>'Rantai Pasok Lokal','conservation'=>'Konservasi Lingkungan','capacity_building'=>'Peningkatan Kapasitas','infrastructure'=>'Infrastruktur Pendukung'] as $k=>$v)
                    <option value="{{ $k }}" @selected(old('partnership_type') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-12">
            <label class="form-label fw-semibold">Tujuan Kemitraan</label>
            <textarea name="objective" rows="2" class="form-control" required>{{ old('objective') }}</textarea>
        </div>
        <div class="col-12">
            <label class="form-label fw-semibold">Hak dan Kewajiban Para Pihak</label>
            <textarea name="rights_obligations" rows="3" class="form-control" required>{{ old('rights_obligations') }}</textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">Manfaat yang Diharapkan</label>
            <textarea name="expected_benefits" rows="2" class="form-control">{{ old('expected_benefits') }}</textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">Identifikasi Risiko Awal</label>
            <textarea name="initial_risks" rows="2" class="form-control">{{ old('initial_risks') }}</textarea>
        </div>

        <div class="col-md-3">
            <label class="form-label fw-semibold">Tanggal Mulai</label>
            <input type="date" name="starts_at" value="{{ old('starts_at', now()->format('Y-m-d')) }}" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Tanggal Berakhir</label>
            <input type="date" name="ends_at" value="{{ old('ends_at', now()->addYear()->format('Y-m-d')) }}" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Jenis Relasi Jejaring</label>
            <select name="relationship_type" class="form-select" required>
                @foreach(['co_marketing'=>'Co-Marketing','supply_chain'=>'Supply Chain','conservation'=>'Conservation','capacity_building'=>'Capacity Building','infrastructure'=>'Infrastructure','governance'=>'Governance'] as $k=>$v)
                    <option value="{{ $k }}" @selected(old('relationship_type') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Kekuatan Relasi (1–5)</label>
            <input type="number" name="relationship_strength" value="{{ old('relationship_strength', 4) }}" min="1" max="5" class="form-control" required>
        </div>

        <div class="col-md-8">
            <label class="form-label fw-semibold">Pihak Mitra yang Dilibatkan (Pilih minimal 1)</label>
            <select name="partner_ids[]" class="form-select" multiple size="5" required>
                @foreach($stakeholders as $s)
                    <option value="{{ $s->id }}" @selected(in_array($s->id, old('partner_ids', [])))>{{ $s->name }} ({{ $s->type_label }})</option>
                @endforeach
            </select>
            <small class="text-muted">Tahan Ctrl/Cmd untuk memilih lebih dari satu stakeholder. Pengusul otomatis tercatat sebagai pihak.</small>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold">Dokumen MoU (PDF/DOCX)</label>
            <input type="file" name="agreement_file" class="form-control mb-2">
            <label class="form-label fw-semibold">Dokumen PKS (PDF/DOCX)</label>
            <input type="file" name="pks_file" class="form-control">
            <small class="text-muted d-block mt-1">Catatan: Bukan tanda tangan digital tersertifikasi (sesuai batas lingkup DFD Level 0).</small>
        </div>

        <div class="col-12 d-flex gap-2">
            <button type="submit" name="submit_action" value="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i> Ajukan ke DMO</button>
            <button type="submit" name="submit_action" value="draft" class="btn btn-outline-secondary">Simpan sebagai Draf</button>
            <a href="{{ route('partnerships.index') }}" class="btn btn-link">Batal</a>
        </div>
    </form>
</div>
@endsection
