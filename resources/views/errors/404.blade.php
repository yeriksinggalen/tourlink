<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — Halaman Tidak Ditemukan | TourLink</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light min-vh-100 d-flex align-items-center justify-content-center p-4">
<div class="tl-card p-5 text-center" style="max-width:520px;">
    <div class="display-4 text-warning mb-2"><i class="bi bi-compass"></i></div>
    <h4 class="fw-bold mb-2">404 — Halaman Tidak Ditemukan</h4>
    <p class="text-muted small mb-4">Tautan atau berkas yang Anda cari tidak tersedia di sistem TourLink Pesisir Arunika.</p>
    <a href="{{ url('/dashboard') }}" class="btn btn-primary btn-sm"><i class="bi bi-house me-1"></i> Kembali ke Beranda</a>
</div>
</body>
</html>
