<p align="center">
  <img src="docs/banner.svg" alt="TourLink" width="100%">
</p>

<p align="center">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white">
  <img alt="Tailwind CSS" src="https://img.shields.io/badge/Tailwind%20CSS-4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white">
  <img alt="Cytoscape.js" src="https://img.shields.io/badge/Cytoscape.js-Network-F7DF1E?style=for-the-badge">
  <img alt="Lisensi" src="https://img.shields.io/badge/Lisensi-MIT-16A34A?style=for-the-badge">
    <img alt="Studi Kasus" src="https://img.shields.io/badge/Studi%20Kasus-BUKU%20SIM-0F766E?style=for-the-badge&logo=bookstack&logoColor=white">
</p>

<p align="center">
  <b>Sistem manajemen jejaring dan kemitraan pemangku kepentingan pariwisata dengan peta jaringan, penilaian keberlanjutan, dan DSS.</b>
</p>

<p align="center">
  <a href="docs/ALUR-SISTEM.md">📘 Panduan Alur Sistem</a> ·
  <a href="#-fitur-utama">✨ Fitur</a> ·
  <a href="#️-tampilan-aplikasi">🖼️ Tampilan</a> ·
  <a href="#-menjalankan-secara-lokal">🚀 Instalasi</a> ·
  <a href="#-sitasi">📚 Sitasi</a>
</p>

---

## 📖 Tentang

**TourLink** membantu destinasi (studi kasus: *Pesisir Arunika*) mengelola kolaborasi antara Pemda, DMO, Pokdarwis, UMKM, operator tur, dan homestay. Sistem mencakup **12 modul**: dari data stakeholder, **peta jaringan** dengan analisis sentralitas, alur **kemitraan/MoU**, program kolaboratif dan alokasi sumber daya, komunikasi, risiko, penilaian **KPI, Triple Bottom Line, dan CHSE**, kebijakan, sampai **DSS** dengan Weighted Sum Model dan *readiness gate*.

> [!TIP]
> **Baru belajar?** Mulailah dari [**Panduan Alur Sistem**](docs/ALUR-SISTEM.md). Panduan ini menjelaskan arsitektur, peran pengguna, alur proses, dan struktur database lewat diagram yang mudah diikuti.

## ✨ Fitur Utama

- **Manajemen stakeholder**: pendaftaran dan verifikasi pemangku kepentingan
- **Peta jaringan**: graf interaktif dengan degree, betweenness centrality, dan density
- **Kemitraan & MoU**: pengajuan, review, persetujuan setiap pihak, riwayat status, perpanjangan
- **Program & sumber daya**: alokasi anggaran/in-kind dan laporan progres tervalidasi
- **Komunikasi**: forum diskusi dan jadwal rapat
- **Risiko**: register risiko per program
- **Penilaian keberlanjutan**: KPI, Triple Bottom Line, CHSE, dan shared value
- **DSS**: Weighted Sum Model 6 kriteria dan skor kesiapan program
- **Arsip & laporan**: dokumen MoU/PKS/notulensi, ekspor Excel dan PDF

## 👥 Peran Pengguna

| Peran | Yang bisa dilakukan |
|---|---|
| `admin` | Panel admin: pengguna, indikator penilaian, pengaturan sistem |
| `pemda`, `dmo` | Regulator dan koordinator: verifikasi, review kemitraan, keputusan |
| `pokdarwis`, `umkm`, `operator_tur`, `homestay` | Mengajukan kemitraan, menjalankan program, melapor progres |

## 🖼️ Tampilan Aplikasi

<table>
<tr><td width="50%" align="center"><img src="docs/screenshots/02_dashboard.jpg" alt="Dashboard"><br><sub><b>Dashboard</b></sub></td><td width="50%" align="center"><img src="docs/screenshots/03_peta_jaringan.jpg" alt="Peta jaringan stakeholder"><br><sub><b>Peta jaringan stakeholder</b></sub></td></tr>
<tr><td width="50%" align="center"><img src="docs/screenshots/04_kemitraan.jpg" alt="Manajemen kemitraan & MoU"><br><sub><b>Manajemen kemitraan & MoU</b></sub></td><td width="50%" align="center"><img src="docs/screenshots/05_program.jpg" alt="Program kolaborasi"><br><sub><b>Program kolaborasi</b></sub></td></tr>
<tr><td width="50%" align="center"><img src="docs/screenshots/06_dss.jpg" alt="DSS: Weighted Sum Model"><br><sub><b>DSS: Weighted Sum Model</b></sub></td><td width="50%" align="center"><img src="docs/screenshots/01_login.jpg" alt="Halaman masuk"><br><sub><b>Halaman masuk</b></sub></td></tr>
</table>



## 🧭 Gambaran Arsitektur

```mermaid
flowchart LR
    S["Stakeholder"] --> N["Peta jaringan"]
    S --> P["Kemitraan / MoU"] --> PR["Program kolaboratif"]
    PR --> PG["Progres"]
    PR --> RK["Risiko"]
    PR --> AS["Penilaian KPI, TBL, CHSE"]
    PG --> DSS{"DSS: skor kesiapan"}
    RK --> DSS
    AS --> DSS
    DSS --> DEC["Keputusan + action item"]
```

Penjelasan lengkap setiap alur, beserta diagram status dan ERD, ada di [**docs/ALUR-SISTEM.md**](docs/ALUR-SISTEM.md).

## 🛠️ Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Tampilan | Blade, Tailwind CSS 4 |
| Graf | Cytoscape.js |
| Logika domain | `NetworkAnalysisService`, `AnalyticsService` |
| Database | MySQL/MariaDB atau SQLite |

## 🚀 Menjalankan Secara Lokal

**Prasyarat:** PHP 8.3+, Composer 2, Node.js 20 atau lebih baru, dan MySQL/MariaDB (misalnya lewat XAMPP). SQLite juga bisa dipakai untuk mencoba.

```bash
git clone https://github.com/yeriksinggalen/tourlink.git
cd tourlink
composer install
npm install
cp .env.example .env          # sesuaikan koneksi database
php artisan key:generate
php artisan migrate --seed    # membuat tabel dan data contoh
php artisan storage:link
npm run build
php artisan serve             # buka http://127.0.0.1:8000
```


**Akun demo** (dibuat oleh seeder, hanya untuk komputer lokal):

| Peran | Login | Kata sandi |
|---|---|---|
| Admin | `admin` | `1234567890` |
| Pemda / DMO / Pokdarwis | `pemda / dmo / pokdarwis` | `1234567890` |
| UMKM / Operator / Homestay | `umkm / operator / homestay` | `1234567890` |

## 📁 Struktur Proyek

```
app/
├── Http/Controllers/   # logika halaman
├── Models/             # model Eloquent (tabel database)
├── Services/           # analisis jaringan & skor kesiapan
routes/web.php           # daftar URL
database/
├── migrations/         # struktur tabel
└── seeders/            # data contoh
resources/views/        # tampilan Blade
docs/
├── ALUR-SISTEM.md      # panduan alur sistem untuk pemula
├── screenshots/        # tangkapan layar aplikasi
├── TourLink_System_Design.drawio
└── banner.svg
```

## 📚 Sitasi

Repositori ini dipakai sebagai studi kasus dalam buku **Sistem Informasi Manajemen (BUKU SIM)**. Jika Anda merujuknya, gunakan format berikut:

```text
Yerik Afrianto Singgalen. (2026). TourLink: Sistem Manajemen Jejaring dan Kemitraan Pemangku Kepentingan Pariwisata [Perangkat lunak]. GitHub. https://github.com/yeriksinggalen/tourlink
```

## ⚖️ Lisensi

Dirilis di bawah [Lisensi MIT](LICENSE). Anda bebas memakai, memodifikasi, dan membagikan kode ini, termasuk untuk pembelajaran, asalkan mencantumkan nama pengembang dan menyertakan teks lisensi.

## 👤 Pengembang

**Yerik Afrianto Singgalen**. Karya inovasi sistem informasi pariwisata.

Lihat juga karya lain dalam seri ini: [NusantaraXR](https://github.com/yeriksinggalen/ar-vr) · [GeoTour](https://github.com/yeriksinggalen/geotour) · [TourCom](https://github.com/yeriksinggalen/tourcom) · [TourDev](https://github.com/yeriksinggalen/tourdev) · [Tourism360](https://github.com/yeriksinggalen/tourism360) · [UrbanCap](https://github.com/yeriksinggalen/urbancap)

---

<p align="center"><sub>Dibuat dengan Laravel · Dokumentasi alur sistem ada di <a href="docs/ALUR-SISTEM.md">docs/ALUR-SISTEM.md</a></sub></p>
