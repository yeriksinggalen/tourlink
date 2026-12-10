@extends('layouts.app')

@section('title', 'Edit Proposal Kemitraan')
@section('page-title', 'Edit / Revisi Proposal: ' . $partnership->title)

@section('content')
<div class="tl-card p-4">
    <form method="POST" action="{{ route('partnerships.update', $partnership) }}" enctype="multipart/form-data" class="row g-3">
        @csrf
        @method('PUT')
        <div class="col-md-6">
            <label class="form-label fw-semibold">Judul Proposal</label>
            <input type="text" name="title" value="{{ old('title', $partnership->title) }}" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Nomor MoU</label>
            <input type="text" name="mou_number" value="{{ old('mou_number', $partnership->mou_number) }}" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Nomor PKS</label>
            <input type="text" name="pks_number" value="{{ old('pks_number', $partnership->pks_number) }}" class="form-control">
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold">Jenis Kemitraan</label>
            <select name="partnership_type" class="form-select" required>
                @foreach(['co_management','co_marketing','supply_chain','conservation','capacity_building','infrastructure'] as $t)
                    <option value="{{ $t }}" @selected(old('partnership_type', $partnership->partnership_type) === $t)>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12">
            <label class="form-label fw-semibold">Tujuan</label>
            <textarea name="objective" rows="2" class="form-control" required>{{ old('objective', $partnership->objective) }}</textarea>
        </div>
        <div class="col-12">
            <label class="form-label fw-semibold">Hak dan Kewajiban Mitra</label>
            <textarea name="rights_obligations" rows="3" class="form-control" required>{{ old('rights_obligations', $partnership->rights_obligations) }}</textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">Manfaat Diharapkan</label>
            <textarea name="expected_benefits" rows="2" class="form-control">{{ old('expected_benefits', $partnership->expected_benefits) }}</textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">Risiko Awal</label>
            <textarea name="initial_risks" rows="2" class="form-control">{{ old('initial_risks', $partnership->initial_risks) }}</textarea>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold">Tanggal Mulai</label>
            <input type="date" name="starts_at" value="{{ old('starts_at', optional($partnership->starts_at)->format('Y-m-d')) }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold">Tanggal Berakhir</label>
            <input type="date" name="ends_at" value="{{ old('ends_at', optional($partnership->ends_at)->format('Y-m-d')) }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold">Unggah / Perbarui MoU</label>
            <input type="file" name="agreement_file" class="form-control mb-2">
            <label class="form-label fw-semibold">Unggah / Perbarui PKS</label>
            <input type="file" name="pks_file" class="form-control">
        </div>
        @if(in_array($partnership->status, ['draft', 'revision_requested']))
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="resubmit" value="1" id="resubmit" checked>
                    <label class="form-check-label fw-semibold" for="resubmit">Ajukan kembali ke DMO untuk verifikasi</label>
                </div>
            </div>
        @endif
        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="{{ route('partnerships.show', $partnership) }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
