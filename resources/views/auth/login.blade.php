<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — TourLink (Pesisir Arunika)</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-vh-100 d-flex align-items-center" style="background: linear-gradient(135deg, #0b1f33 0%, #0f2942 55%, #0d9488 100%);">
<div class="container py-4">
    <div class="row justify-content-center align-items-stretch g-4">
        <div class="col-lg-6 d-flex flex-column justify-content-between">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden h-100 bg-dark text-white">
                <div class="position-relative flex-grow-1" style="min-height:310px;">
                    <img src="{{ asset('images/arunika/hero-arunika.jpg') }}" alt="Jejaring Destinasi Pesisir Arunika" class="w-100 h-100" style="object-fit:cover; min-height:310px;">
                    <div class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column justify-content-between p-4" style="background: linear-gradient(180deg, rgba(11,31,51,0.35) 0%, rgba(11,31,51,0.9) 100%);">
                        <div class="d-flex align-items-center gap-2">
                            <span class="rounded-3 text-white px-3 py-1 fw-bold" style="background:#0d9488;">TL</span>
                            <span class="badge bg-warning text-dark">PAR 207 • MIS &amp; DSS</span>
                        </div>
                        <div>
                            <h3 class="fw-bold mb-1">Jejaring Destinasi Pesisir Arunika</h3>
                            <p class="small text-white-50 mb-3">Sistem informasi manajemen jejaring dan kemitraan pariwisata multipihak berbasis kolaborasi, tata kelola, dan keberlanjutan.</p>
                            <div class="row g-2">
                                <div class="col-4"><img src="{{ asset('images/arunika/karang-biru.jpg') }}" class="rounded-3 w-100" style="height:70px; object-fit:cover;" alt="Karang Biru"></div>
                                <div class="col-4"><img src="{{ asset('images/arunika/mangrove-teluk.jpg') }}" class="rounded-3 w-100" style="height:70px; object-fit:cover;" alt="Mangrove"></div>
                                <div class="col-4"><img src="{{ asset('images/arunika/umkm-kuliner.jpg') }}" class="rounded-3 w-100" style="height:70px; object-fit:cover;" alt="UMKM"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-lg rounded-4 p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <h4 class="fw-bold text-dark mb-1">Masuk ke TourLink</h4>
                    <p class="small text-muted mb-3">Masukkan username/email dan kata sandi Anda, atau pilih peran demo di bawah.</p>

                    @if(session('success'))
                        <div class="alert alert-success py-2 small">{{ session('success') }}</div>
                    @endif
                    @if($errors->any())
                        <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
                    @endif

                    <form id="loginForm" method="POST" action="{{ route('login.attempt') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="loginInput" class="form-label fw-semibold small">Username atau Email</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                                <input id="loginInput" type="text" name="login" value="{{ old('login', 'user') }}" class="form-control" placeholder="user" autocomplete="username" required autofocus>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="passwordInput" class="form-label fw-semibold small">Kata Sandi</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                                <input id="passwordInput" type="password" name="password" class="form-control" placeholder="1234567890" autocomplete="current-password" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePwdBtn" onclick="togglePassword()" title="Tampilkan / Sembunyikan Kata Sandi">
                                    <i id="togglePwdIcon" class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                                <label class="form-check-label small" for="remember">Ingat sesi saya</label>
                            </div>
                            <span id="selectedRoleHint" class="badge badge-soft-info d-none"></span>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" style="background:#0d9488; border-color:#0d9488;">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
                        </button>
                    </form>
                </div>

                <div class="mt-4 pt-3 border-top">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted">Pilih peran demo (sandi: <code>1234567890</code>):</span>
                    </div>
                    <div class="d-flex flex-wrap gap-1" id="demoChips">
                        @foreach([
                            ['user', 'User (Default)'],
                            ['admin', 'Administrator'],
                            ['pemda', 'Pemda'],
                            ['dmo', 'DMO'],
                            ['pokdarwis', 'Pokdarwis'],
                            ['umkm', 'UMKM'],
                            ['operator', 'Operator Tur'],
                            ['homestay', 'Homestay'],
                        ] as [$uname, $label])
                            <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 demo-chip" style="font-size:0.75rem;"
                                    onclick="fillLogin(this, '{{ $uname }}', '{{ $label }}')">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function fillLogin(btn, username, label) {
    document.getElementById('loginInput').value = username;
    document.getElementById('passwordInput').value = '1234567890';
    document.querySelectorAll('.demo-chip').forEach(el => {
        el.classList.remove('btn-primary', 'text-white');
        el.classList.add('btn-outline-secondary');
    });
    btn.classList.remove('btn-outline-secondary');
    btn.classList.add('btn-primary', 'text-white');
    const hint = document.getElementById('selectedRoleHint');
    hint.textContent = 'Siap masuk: ' + label;
    hint.classList.remove('d-none');
}

function togglePassword() {
    const input = document.getElementById('passwordInput');
    const icon = document.getElementById('togglePwdIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('bi-eye', 'bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('bi-eye-slash', 'bi-eye');
    }
}
</script>
</body>
</html>
