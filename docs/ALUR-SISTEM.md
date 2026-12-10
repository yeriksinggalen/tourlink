# Panduan Alur Sistem TourLink (Kolaborasi Pemangku Kepentingan Pariwisata)

Dokumen ini ditulis untuk pemula. Bacalah berurutan: gambaran besar, peran pengguna, alur kerja, lalu struktur database. Semua diagram ditulis dengan [Mermaid](https://mermaid.js.org/) sehingga langsung tampil sebagai gambar di GitHub.

## 1. Aplikasi ini untuk apa?

TourLink adalah sistem untuk **mengelola kolaborasi antar pemangku kepentingan pariwisata** (Pemda, DMO, Pokdarwis, UMKM, operator tur, homestay). Aplikasi ini terdiri dari 12 modul:

| No | Modul | Isinya |
|---|---|---|
| 1 | Stakeholder | Data dan verifikasi pemangku kepentingan |
| 2 | Peta jaringan | Visualisasi hubungan antar stakeholder dan analisis jaringan |
| 3 | Kemitraan | Pengajuan, review, persetujuan para pihak, dan perpanjangan MoU/PKS |
| 4 & 6 | Program & sumber daya | Program kolaboratif, alokasi anggaran/sumber daya, laporan progres |
| 5 | Komunikasi | Forum diskusi dan jadwal rapat |
| 7 | Risiko | Daftar risiko per program |
| 8, 9, 11 | Penilaian | KPI, Triple Bottom Line (TBL), CHSE, shared value |
| 10 | Kebijakan | Regulasi dan tata kelola |
| 12 | DSS | Pemeringkatan WSM dan *readiness gate* untuk keputusan program |
| + | Laporan & dokumen | Ekspor Excel/PDF, arsip MoU, notulensi, poster, bukti kegiatan |

## 2. Teknologi yang dipakai

| Lapisan | Teknologi | Fungsinya |
|---|---|---|
| Backend | Laravel (PHP) | Routing, logika bisnis, autentikasi |
| Tampilan | Blade + Tailwind CSS | Halaman HTML |
| Peta jaringan | Cytoscape.js | Menggambar graf stakeholder |
| Logika domain | `app/Services/*` | Analisis jaringan, skor kesiapan, analitik |
| Database | MySQL/MariaDB atau SQLite | Menyimpan semua data |

## 3. Gambaran besar arsitektur

```mermaid
flowchart LR
    U["Pengguna<br/>(browser)"] -->|"login"| R["routes/web.php"]
    R --> MW{"Middleware<br/>auth & role"}
    MW --> C["Controller per modul<br/>Stakeholder, Network, Partnership,<br/>Program, Communication, Risk,<br/>Assessment, Policy, Dss,<br/>Report, Document, Admin"]
    C --> S["Service<br/>NetworkAnalysisService<br/>AnalyticsService"]
    S <--> M["Model Eloquent"]
    C <--> M
    M <--> DB[("Database")]
    C --> FS[("Penyimpanan file<br/>dokumen & lampiran")]
    C --> V["View Blade + Cytoscape"] --> U
```

## 4. Peran pengguna

Setiap akun bisa dihubungkan ke satu stakeholder (kolom `users.stakeholder_id`). Peran didefinisikan di `app/Models/Role.php`.

```mermaid
flowchart TB
    ADM["admin"] --> A["Panel admin: pengguna, indikator penilaian,<br/>pengaturan sistem (ambang risiko, ambang keputusan)"]
    OPS["Peran operasional<br/>pemda, dmo, pokdarwis,<br/>umkm, operator_tur, homestay"] --> B["Mengakses 12 modul sesuai kewenangan:<br/>mengajukan kemitraan, mengisi progres,<br/>berdiskusi, mengunggah dokumen"]
    REG["pemda / dmo<br/>(regulator & koordinator)"] --> C["Umumnya bertugas memverifikasi stakeholder,<br/>meninjau kemitraan, memvalidasi progres,<br/>dan mengambil keputusan DSS"]
```

Aturan rinci siapa boleh memverifikasi atau menyetujui ada di masing-masing controller dan di middleware `role`.

## 5. Alur utama

### 5a. Gambaran siklus kolaborasi

```mermaid
flowchart LR
    S["1. Daftarkan stakeholder<br/>lalu verifikasi"] --> N["2. Lihat peta jaringan"]
    S --> P["3. Ajukan kemitraan"]
    P --> PR["4. Program kolaboratif<br/>+ alokasi sumber daya"]
    PR --> PG["5. Laporan progres<br/>divalidasi"]
    PR --> RK["6. Catat risiko"]
    PR --> AS["7. Penilaian KPI / TBL / CHSE"]
    PG --> DSS["8. DSS: skor kesiapan<br/>+ WSM"]
    RK --> DSS
    AS --> DSS
    DSS --> DEC["9. Keputusan + action item"]
    DEC -.-> PR
```

### 5b. Status sebuah kemitraan

```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> submitted: diajukan stakeholder pengusul
    submitted --> under_review: mulai ditinjau
    under_review --> revision_requested: perlu perbaikan
    revision_requested --> submitted: diajukan ulang
    under_review --> pending_approvals: lolos verifikasi
    under_review --> rejected: ditolak
    pending_approvals --> active: semua pihak menyetujui
    active --> expired: masa berlaku habis
    active --> closed: ditutup
    expired --> [*]
    rejected --> [*]
    closed --> [*]
```

Setiap perubahan status dicatat di tabel `partnership_histories`, dan perpanjangan membuat kemitraan baru yang menunjuk ke kemitraan lama lewat `parent_partnership_id`.

### 5c. Bagaimana DSS memberi rekomendasi?

```mermaid
flowchart TD
    A["Rata-rata indeks penilaian program"] --> F
    B["Rata-rata progres yang tervalidasi"] --> F
    C["Jumlah risiko tinggi<br/>(skor ≥ ambang risiko)"] --> PEN["Penalti risiko<br/>4 per risiko, maks 15"]
    PEN --> F["Skor kesiapan =<br/>0,7 × penilaian + 0,3 × progres − penalti"]
    F --> G{"Bandingkan dengan<br/>ambang di pengaturan"}
    G -->|"≥ ambang lanjut"| O1["continue_expand<br/>lanjutkan & kembangkan"]
    G -->|"≥ ambang perbaikan"| O2["fix_action_plan<br/>perbaiki dengan rencana aksi"]
    G -->|"di bawahnya"| O3["redesign<br/>rancang ulang program"]
```

Selain itu ada **WSM (Weighted Sum Model)** yang menilai kemitraan atau program dari enam kriteria: urgensi, dampak, kelayakan, inklusivitas, keberlanjutan, dan ketersediaan sumber daya (skor 0 sampai 100).

### 5d. Peta jaringan

`NetworkAnalysisService` mengubah kemitraan aktif menjadi graf: stakeholder menjadi **simpul**, kemitraan menjadi **garis**. Lalu dihitung *degree centrality*, *betweenness centrality* (algoritma Brandes), dan *density* jaringan, untuk melihat siapa yang paling sentral dan siapa yang masih terisolasi.

## 6. Struktur database (ERD)

```mermaid
erDiagram
    ROLES ||--o{ USERS : "dimiliki"
    STAKEHOLDERS |o--o{ USERS : "akun"
    STAKEHOLDERS ||--o{ PARTNERSHIPS : "mengusulkan"
    PARTNERSHIPS ||--o{ PARTNERSHIP_PARTIES : "para pihak"
    STAKEHOLDERS ||--o{ PARTNERSHIP_PARTIES : "terlibat"
    PARTNERSHIPS ||--o{ PARTNERSHIP_HISTORIES : "riwayat status"
    PARTNERSHIPS |o--o{ PROGRAMS : "menaungi"
    POLICIES |o--o{ PROGRAMS : "dasar kebijakan"
    PROGRAMS ||--o{ ALLOCATIONS : "sumber daya"
    STAKEHOLDERS ||--o{ ALLOCATIONS : "menerima"
    ALLOCATIONS ||--o{ PROGRESS_UPDATES : "progres"
    PROGRAMS ||--o{ RISKS : "risiko"
    PROGRAMS ||--o{ ASSESSMENTS : "dinilai"
    ASSESSMENTS ||--o{ ASSESSMENT_SCORES : "skor"
    INDICATORS ||--o{ ASSESSMENT_SCORES : "indikator"
    PROGRAMS ||--o{ DECISIONS : "keputusan"
    DECISIONS ||--o{ ACTION_ITEMS : "tindak lanjut"
    PROGRAMS ||--o{ DSS_EVALUATIONS : "WSM"
    PROGRAMS ||--o{ MEETINGS : "rapat"
    COMMUNICATIONS ||--o{ COMMUNICATION_REPLIES : "balasan"
    USERS ||--o{ INTERNAL_NOTIFICATIONS : "notifikasi"
    USERS ||--o{ DOCUMENTS : "mengunggah"

    STAKEHOLDERS {
        string name
        string type "pemda, dmo, pokdarwis, umkm, ..."
        string classification
        string status "pending, verified, suspended"
    }
    PARTNERSHIPS {
        int proposer_id FK
        int parent_partnership_id FK
        string partnership_type
        string status "draft ... active, expired"
    }
    PROGRESS_UPDATES {
        int allocation_id FK
        string validation_status "pending, validated, rejected"
    }
    ASSESSMENTS {
        int program_id FK
        string assessment_type "KPI, TBL, CHSE, COMPREHENSIVE"
        string status "draft, submitted, verified"
    }
    DECISIONS {
        int program_id FK
        decimal readiness_score
        string outcome "continue_expand, fix_action_plan, redesign"
    }
```

## 7. Di mana mencari kodenya?

| Kalau ingin mengubah... | Buka file ini |
|---|---|
| Alamat URL | `routes/web.php` |
| Daftar peran | `app/Models/Role.php` |
| Alur kemitraan | `app/Http/Controllers/PartnershipController.php` |
| Program, alokasi, progres | `app/Http/Controllers/ProgramController.php` |
| DSS (WSM & keputusan) | `app/Http/Controllers/DssController.php` |
| Rumus skor kesiapan | `app/Services/AnalyticsService.php` |
| Analisis jaringan | `app/Services/NetworkAnalysisService.php` |
| Struktur tabel | `database/migrations/` |

Desain sistem versi draw.io ada di [`docs/TourLink_System_Design.drawio`](./TourLink_System_Design.drawio). Buka di [app.diagrams.net](https://app.diagrams.net).

## 8. Menjalankan di komputer sendiri

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```
