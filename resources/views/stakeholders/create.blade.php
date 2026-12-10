@extends('layouts.app')

@section('title', 'Registrasi Stakeholder')
@section('page-title', 'Registrasi Stakeholder Baru')
@section('page-subtitle', 'Tambahkan organisasi mitra ke dalam Jejaring Destinasi Pesisir Arunika')

@section('content')
<div class="tl-card p-4">
    <form method="POST" action="{{ route('stakeholders.store') }}" class="row g-3">
        @csrf
        <div class="col-md-6">
            <label class="form-label fw-semibold">Nama Organisasi / Usaha</label>
            <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Tipe Stakeholder</label>
            <select name="type" class="form-select" required>
                @foreach(['pemda'=>'Pemerintah Daerah','dmo'=>'DMO / Forum Destinasi','pokdarwis'=>'Pokdarwis','umkm'=>'UMKM Wisata','operator_tur'=>'Operator Tur','homestay'=>'Pengelola Homestay','mitra_lain'=>'Mitra Lainnya'] as $k=>$v)
                    <option value="{{ $k }}" @selected(old('type') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Klasifikasi</label>
            <select name="classification" class="form-select" required>
                @foreach(['regulator'=>'Regulator','coordinator'=>'Koordinator','community'=>'Komunitas','operational'=>'Operasional','strategic'=>'Strategis'] as $k=>$v)
                    <option value="{{ $k }}" @selected(old('classification') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">Kontak</label>
            <input type="text" name="contact" value="{{ old('contact') }}" class="form-control" placeholder="email / telepon">
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">Alamat</label>
            <input type="text" name="address" value="{{ old('address') }}" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Skor Kapasitas (1-100)</label>
            <input type="number" name="capacity_score" value="{{ old('capacity_score', 70) }}" min="1" max="100" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Skor Power / Pengaruh (1-100)</label>
            <input type="number" name="power_score" value="{{ old('power_score', 65) }}" min="1" max="100" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Skor Interest / Kepentingan (1-100)</label>
            <input type="number" name="interest_score" value="{{ old('interest_score', 75) }}" min="1" max="100" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Kesiapan CHSE Awal (%)</label>
            <input type="number" step="0.1" name="chse_readiness_score" value="{{ old('chse_readiness_score', 70) }}" min="0" max="100" class="form-control">
        </div>
        <div class="col-12">
            <label class="form-label fw-semibold">Deskripsi Peran &amp; Layanan</label>
            <textarea name="description" rows="3" class="form-control">{{ old('description') }}</textarea>
        </div>
        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Simpan Stakeholder</button>
            <a href="{{ route('stakeholders.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
