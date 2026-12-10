@extends('layouts.app')

@section('title', 'Administrasi Sistem')
@section('page-title', 'Panel Administrator — Akun, Role, Master Indikator, Parameter & Audit Log')
@section('page-subtitle', 'Pengendalian akses berbasis role (RBAC) dan konfigurasi parameter simulasi TourLink')

@section('content')
<ul class="nav nav-pills mb-4 gap-2">
    @foreach(['users'=>'Akun Pengguna','roles'=>'Role & Kewenangan','indicators'=>'Master Indikator','settings'=>'Parameter Evaluasi','audit'=>'Audit Log'] as $k=>$label)
        <li class="nav-item">
            <a class="nav-link {{ $tab === $k ? 'active' : 'bg-white border' }}" href="{{ route('admin.index', ['tab' => $k]) }}">{{ $label }}</a>
        </li>
    @endforeach
</ul>

@if($tab === 'users')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="tl-card p-3">
            <h6 class="fw-bold mb-3">Tambah Pengguna Baru</h6>
            <form method="POST" action="{{ route('admin.users.store') }}" class="row g-2">
                @csrf
                <div class="col-12"><label class="form-label small">Username</label><input type="text" name="username" class="form-control form-control-sm" required></div>
                <div class="col-12"><label class="form-label small">Nama Lengkap</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                <div class="col-12"><label class="form-label small">Email</label><input type="email" name="email" class="form-control form-control-sm" required></div>
                <div class="col-12">
                    <label class="form-label small">Role</label>
                    <select name="role_id" class="form-select form-select-sm" required>
                        @foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small">Stakeholder Terkait (Opsional untuk Admin)</label>
                    <select name="stakeholder_id" class="form-select form-select-sm">
                        <option value="">-- Tidak terikat stakeholder --</option>
                        @foreach($stakeholders as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-12"><label class="form-label small">Password (kosongkan = 1234567890)</label><input type="text" name="password" class="form-control form-control-sm" placeholder="1234567890"></div>
                <div class="col-12"><button class="btn btn-sm btn-primary w-100">Buat Akun</button></div>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="tl-card p-3">
            <h6 class="fw-bold mb-3">Daftar Akun Pengguna</h6>
            <div class="table-responsive">
                <table class="table table-sm small align-middle mb-0">
                    <thead class="table-light"><tr><th>Username / Nama</th><th>Role</th><th>Organisasi</th><th>Status &amp; Aksi</th></tr></thead>
                    <tbody>
                        @foreach($users as $u)
                            <tr>
                                <td>
                                    <strong>{{ $u->username }}</strong> — {{ $u->name }}
                                    <div class="text-muted">{{ $u->email }}</div>
                                </td>
                                <td colspan="3">
                                    <form method="POST" action="{{ route('admin.users.update', $u) }}" class="row g-1 align-items-center">
                                        @csrf @method('PUT')
                                        <div class="col-md-3">
                                            <select name="role_id" class="form-select form-select-sm">
                                                @foreach($roles as $r)<option value="{{ $r->id }}" @selected($u->role_id === $r->id)>{{ $r->name }}</option>@endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <select name="stakeholder_id" class="form-select form-select-sm">
                                                <option value="">-- Tanpa Stakeholder --</option>
                                                @foreach($stakeholders as $s)<option value="{{ $s->id }}" @selected($u->stakeholder_id === $s->id)>{{ $s->name }}</option>@endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <select name="status" class="form-select form-select-sm">
                                                <option value="active" @selected($u->status === 'active')>Aktif</option>
                                                <option value="inactive" @selected($u->status === 'inactive')>Nonaktif</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-check small m-0" title="Reset kata sandi ke 1234567890">
                                                <input class="form-check-input" type="checkbox" name="reset_password" value="1" id="rst{{ $u->id }}">
                                                <label class="form-check-label" for="rst{{ $u->id }}">Reset Sandi</label>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <button class="btn btn-xs btn-outline-primary w-100">Simpan</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@elseif($tab === 'roles')
<div class="tl-card p-3">
    <h6 class="fw-bold mb-3">Matriks 7 Role &amp; Pembatasan Kewenangan Backend</h6>
    <table class="table table-sm table-bordered small mb-0">
        <thead class="table-light"><tr><th>Kode Role</th><th>Nama Role</th><th>Jumlah Akun</th><th>Deskripsi Hak Akses</th></tr></thead>
        <tbody>
            @foreach($roles as $r)
                <tr>
                    <td><code>{{ $r->code }}</code></td>
                    <td class="fw-semibold">{{ $r->name }}</td>
                    <td>{{ $r->users_count }}</td>
                    <td>{{ $r->description }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@elseif($tab === 'indicators')
<div class="tl-card p-3 mb-4">
    <h6 class="fw-bold mb-2">Tambah Indikator Master</h6>
    <form method="POST" action="{{ route('admin.indicators.store') }}" class="row g-2">
        @csrf
        <div class="col-md-2"><input type="text" name="code" class="form-control form-control-sm" placeholder="Kode" required></div>
        <div class="col-md-3"><input type="text" name="name" class="form-control form-control-sm" placeholder="Nama Indikator" required></div>
        <div class="col-md-2">
            <select name="module_group" class="form-select form-select-sm">
                <option value="KPI">KPI</option><option value="TBL">TBL</option><option value="CHSE">CHSE</option><option value="GOVERNANCE">GOVERNANCE</option>
            </select>
        </div>
        <div class="col-md-2"><input type="text" name="dimension" class="form-control form-control-sm" placeholder="Dimensi" required></div>
        <div class="col-md-1"><input type="text" name="unit" value="skor" class="form-control form-control-sm" required></div>
        <div class="col-md-1"><input type="number" step="0.01" name="target" value="80" class="form-control form-control-sm" required></div>
        <div class="col-md-1"><button class="btn btn-sm btn-primary w-100">Tambah</button></div>
        <input type="hidden" name="weight" value="0.20">
    </form>
</div>
<div class="tl-card p-3">
    <h6 class="fw-bold mb-3">Daftar Master Indikator</h6>
    <table class="table table-sm small mb-0">
        <thead class="table-light"><tr><th>Kode</th><th>Grup / Dimensi</th><th>Nama</th><th>Target</th><th>Bobot</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
            @foreach($indicators as $ind)
                <tr>
                    <td><code>{{ $ind->code }}</code></td>
                    <td>{{ $ind->module_group }} / {{ $ind->dimension }}</td>
                    <td>{{ $ind->name }}</td>
                    <td colspan="4">
                        <form method="POST" action="{{ route('admin.indicators.update', $ind) }}" class="row g-1 align-items-center">
                            @csrf @method('PUT')
                            <div class="col-3"><input type="number" step="0.01" name="target" value="{{ $ind->target }}" class="form-control form-control-sm"></div>
                            <div class="col-3"><input type="number" step="0.01" name="weight" value="{{ $ind->weight }}" class="form-control form-control-sm"></div>
                            <div class="col-3">
                                <select name="active" class="form-select form-select-sm">
                                    <option value="1" @selected($ind->active)>Aktif</option>
                                    <option value="0" @selected(!$ind->active)>Nonaktif</option>
                                </select>
                            </div>
                            <div class="col-3"><button class="btn btn-xs btn-outline-primary py-0 w-100">Simpan</button></div>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@elseif($tab === 'settings')
@php
    $map = $settings->pluck('value', 'key');
    $dssW = json_decode($map['dss_weights'] ?? '{}', true) ?: [];
@endphp
<div class="tl-card p-4">
    <h6 class="fw-bold mb-3">Pengaturan Parameter Evaluasi, Ambang Risiko &amp; Bobot DSS</h6>
    <form method="POST" action="{{ route('admin.settings.update') }}" class="row g-3">
        @csrf @method('PUT')
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Nama Destinasi Studi Kasus</label>
            <input type="text" name="destination_name" value="{{ $map['destination_name'] ?? 'Jejaring Destinasi Pesisir Arunika' }}" class="form-control form-control-sm" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Ambang Readiness: Lanjutkan (≥)</label>
            <input type="number" name="readiness_threshold_continue" value="{{ $map['readiness_threshold_continue'] ?? 75 }}" class="form-control form-control-sm" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Ambang Readiness: Perbaiki (≥)</label>
            <input type="number" name="readiness_threshold_fix" value="{{ $map['readiness_threshold_fix'] ?? 55 }}" class="form-control form-control-sm" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Ambang Risiko Tinggi/Kritis (≥)</label>
            <input type="number" name="risk_threshold_high" value="{{ $map['risk_threshold_high'] ?? 15 }}" min="1" max="25" class="form-control form-control-sm" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Ambang Risiko Sedang (≥)</label>
            <input type="number" name="risk_threshold_medium" value="{{ $map['risk_threshold_medium'] ?? 8 }}" min="1" max="25" class="form-control form-control-sm" required>
        </div>
        <div class="col-12"><hr class="my-1"><h6 class="small fw-bold">Bobot Kriteria DSS WSM (Total ideal = 1.00)</h6></div>
        @foreach(['urgency'=>'Urgensi','impact'=>'Dampak','feasibility'=>'Kelayakan','inclusivity'=>'Inklusivitas','sustainability'=>'Keberlanjutan','resource_availability'=>'Ketersediaan Sumber Daya'] as $k=>$lbl)
            <div class="col-md-2">
                <label class="form-label small">{{ $lbl }}</label>
                <input type="number" step="0.01" min="0" max="1" name="dss_weights[{{ $k }}]" value="{{ $dssW[$k] ?? 0.15 }}" class="form-control form-control-sm" required>
            </div>
        @endforeach
        <div class="col-12">
            <button class="btn btn-primary btn-sm">Simpan Parameter Sistem</button>
        </div>
    </form>
</div>
@else
<div class="tl-card p-3">
    <h6 class="fw-bold mb-3">Audit Log Aktivitas Sistem</h6>
    <div class="table-responsive">
        <table class="table table-sm small mb-2">
            <thead class="table-light"><tr><th>Waktu</th><th>Pengguna</th><th>Event</th><th>Entitas</th><th>Metadata</th><th>IP</th></tr></thead>
            <tbody>
                @foreach($auditLogs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('d M Y H:i:s') }}</td>
                        <td>{{ $log->user?->username ?? 'Guest/Sistem' }}</td>
                        <td><code>{{ $log->event }}</code></td>
                        <td>{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                        <td><code class="small">{{ json_encode($log->metadata) }}</code></td>
                        <td>{{ $log->ip_address }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $auditLogs->links() }}
</div>
@endif
@endsection
