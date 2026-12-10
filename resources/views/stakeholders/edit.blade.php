@extends('layouts.app')

@section('title', 'Ubah Profil Stakeholder')
@section('page-title', 'Ubah Profil: ' . $stakeholder->name)

@section('content')
<div class="tl-card p-4">
    <form method="POST" action="{{ route('stakeholders.update', $stakeholder) }}" class="row g-3">
        @csrf
        @method('PUT')
        <div class="col-md-6">
            <label class="form-label fw-semibold">Nama Organisasi</label>
            <input type="text" name="name" value="{{ old('name', $stakeholder->name) }}" class="form-control" required>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">Kontak</label>
            <input type="text" name="contact" value="{{ old('contact', $stakeholder->contact) }}" class="form-control">
        </div>
        <div class="col-md-8">
            <label class="form-label fw-semibold">Alamat</label>
            <input type="text" name="address" value="{{ old('address', $stakeholder->address) }}" class="form-control">
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold">Kesiapan CHSE (%)</label>
            <input type="number" step="0.1" name="chse_readiness_score" value="{{ old('chse_readiness_score', $stakeholder->chse_readiness_score) }}" min="0" max="100" class="form-control">
        </div>

        @can('verify', $stakeholder)
            <div class="col-md-3">
                <label class="form-label fw-semibold">Tipe</label>
                <select name="type" class="form-select">
                    @foreach(['pemda'=>'Pemda','dmo'=>'DMO','pokdarwis'=>'Pokdarwis','umkm'=>'UMKM','operator_tur'=>'Operator Tur','homestay'=>'Homestay','mitra_lain'=>'Mitra Lain'] as $k=>$v)
                        <option value="{{ $k }}" @selected(old('type', $stakeholder->type) === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Klasifikasi</label>
                <select name="classification" class="form-select">
                    @foreach(['regulator','coordinator','community','operational','strategic'] as $c)
                        <option value="{{ $c }}" @selected(old('classification', $stakeholder->classification) === $c)>{{ ucfirst($c) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Kapasitas</label>
                <input type="number" name="capacity_score" value="{{ old('capacity_score', $stakeholder->capacity_score) }}" min="1" max="100" class="form-control">
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Power</label>
                <input type="number" name="power_score" value="{{ old('power_score', $stakeholder->power_score) }}" min="1" max="100" class="form-control">
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Interest</label>
                <input type="number" name="interest_score" value="{{ old('interest_score', $stakeholder->interest_score) }}" min="1" max="100" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Status Verifikasi</label>
                <select name="status" class="form-select">
                    @foreach(['pending','verified','suspended'] as $st)
                        <option value="{{ $st }}" @selected(old('status', $stakeholder->status) === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
        @endcan

        <div class="col-12">
            <label class="form-label fw-semibold">Deskripsi</label>
            <textarea name="description" rows="3" class="form-control">{{ old('description', $stakeholder->description) }}</textarea>
        </div>

        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="{{ route('stakeholders.show', $stakeholder) }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
