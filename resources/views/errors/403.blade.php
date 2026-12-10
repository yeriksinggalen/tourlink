@extends('layouts.app')

@section('title', 'Akses Ditolak (403)')
@section('page-title', '403 — Akses Ditolak')
@section('page-subtitle', 'Pembatasan Hak Akses Berbasis Role (RBAC)')

@section('content')
<div class="tl-card p-5 text-center mx-auto" style="max-width:600px;">
    <div class="display-4 text-danger mb-2"><i class="bi bi-shield-lock-fill"></i></div>
    <h4 class="fw-bold mb-2">Akses Tidak Diizinkan</h4>
    <p class="text-muted small mb-4">
        {{ $exception->getMessage() ?: 'Peran (role) akun Anda tidak memiliki kewenangan untuk mengakses fitur atau melakukan tindakan ini.' }}
    </p>
    <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard</a>
</div>
@endsection
