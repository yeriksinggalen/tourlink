@extends('layouts.app')

@section('title', 'Profil Akun')
@section('page-title', 'Profil Akun & Keamanan')
@section('page-subtitle', 'Informasi akun, peran RBAC, organisasi terkait, dan pembaruan kata sandi')

@section('content')
<div class="row g-4">
    <div class="col-lg-6">
        <div class="tl-card p-4 mb-4">
            <div class="d-flex align-items-center gap-3 mb-3">
                <img src="{{ asset($user->stakeholder?->image_path ?: 'images/arunika/hero-arunika.jpg') }}" class="tl-avatar-img" style="width:64px; height:64px;" alt="{{ $user->name }}">
                <div>
                    <h5 class="fw-bold mb-0">{{ $user->name }}</h5>
                    <div class="small text-muted">Username: <code>{{ $user->username }}</code> • {{ $user->email }}</div>
                    <span class="badge bg-primary mt-1">{{ $user->role?->name }}</span>
                </div>
            </div>
            <dl class="row small mb-0">
                <dt class="col-sm-4">Kewenangan Peran</dt>
                <dd class="col-sm-8">{{ $user->role?->description }}</dd>
                <dt class="col-sm-4">Organisasi Terkait</dt>
                <dd class="col-sm-8">{{ $user->stakeholder?->name ?? 'Administrator Lintas Sistem' }}</dd>
                <dt class="col-sm-4">Status Akun</dt>
                <dd class="col-sm-8"><span class="badge badge-soft-success">{{ $user->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span></dd>
            </dl>
        </div>

        <div class="tl-card p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-key text-primary me-1"></i> Ubah Kata Sandi</h6>
            <form method="POST" action="{{ route('profile.password') }}" class="row g-3">
                @csrf
                @method('PUT')
                <div class="col-12">
                    <label class="form-label small fw-semibold">Kata Sandi Saat Ini</label>
                    <input type="password" name="current_password" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Kata Sandi Baru (min. 8 karakter)</label>
                    <input type="password" name="password" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" name="password_confirmation" class="form-control form-control-sm" required>
                </div>
                <div class="col-12">
                    <button class="btn btn-sm btn-primary">Simpan Kata Sandi Baru</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="tl-card p-4 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-clock-history text-success me-1"></i> Riwayat Aktivitas Terbaru Anda</h6>
            <div class="table-responsive">
                <table class="table table-sm small mb-0">
                    <thead class="table-light">
                        <tr><th>Waktu</th><th>Aktivitas</th><th>Entitas</th><th>IP</th></tr>
                    </thead>
                    <tbody>
                        @forelse($recentActivities as $act)
                            <tr>
                                <td>{{ $act->created_at->format('d M Y H:i') }}</td>
                                <td><code>{{ $act->event }}</code></td>
                                <td>{{ $act->entity_type ? $act->entity_type . ' #' . $act->entity_id : '-' }}</td>
                                <td>{{ $act->ip_address }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center">Belum ada riwayat aktivitas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
