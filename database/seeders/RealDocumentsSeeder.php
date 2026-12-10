<?php

namespace Database\Seeders;

use App\Models\Document;
use App\Models\Meeting;
use App\Models\Partnership;
use App\Models\Policy;
use App\Models\Program;
use App\Models\ProgressUpdate;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\SampleDocumentGenerator;
use Illuminate\Database\Seeder;

class RealDocumentsSeeder extends Seeder
{
    public function run(): void
    {
        if (Document::count() > 0) {
            return;
        }

        $gen = app(SampleDocumentGenerator::class);
        $dmoUser = User::where('username', 'dmo')->first();
        $pemdaUser = User::where('username', 'pemda')->first();
        $pokUser = User::where('username', 'pokdarwis')->first();
        $umkmUser = User::where('username', 'umkm')->first();

        $partnerships = Partnership::with('proposer')->orderBy('id')->get();
        $programs = Program::with('lead')->orderBy('id')->get();
        $policies = Policy::with('owner')->orderBy('id')->get();
        $meetings = Meeting::orderBy('id')->get();

        // 1. MoU PDFs untuk 3 Kemitraan Aktif
        $mouConfigs = [
            0 => ['num' => 'MOU/014/ARUNIKA-DMO/II/2026', 'file' => 'documents/mou/mou-karang-biru-2026.pdf', 'signer2' => 'Dimas Nugroho (Eco-Marine Tour)'],
            1 => ['num' => 'MOU/021/ARUNIKA-DMO/III/2026', 'file' => 'documents/mou/mou-rantai-pasok-chse-2026.pdf', 'signer2' => 'Dewi Lestari (Paguyuban Homestay)'],
            2 => ['num' => 'MOU/029/ARUNIKA-DMO/IV/2026', 'file' => 'documents/mou/mou-mangrove-teluk-2026.pdf', 'signer2' => 'Dra. Ratna Sari (Dispar Arunika)'],
        ];

        foreach ($mouConfigs as $idx => $cfg) {
            $p = $partnerships->get($idx);
            if (! $p) {
                continue;
            }
            $file = $gen->generatePdf($cfg['file'], [
                'title' => 'MoU - ' . $p->title,
                'heading' => 'NOTA KESEPAHAMAN (MEMORANDUM OF UNDERSTANDING)',
                'docNumber' => $cfg['num'],
                'dateLabel' => optional($p->starts_at)->format('d F Y') ?? '2026',
                'sections' => [
                    ['title' => '1. Para Pihak', 'body' => "Pengusul Utama: {$p->proposer?->name}\nKoordinator: DMO Arunika Coastal Forum\nMelibatkan {$p->parties->count()} organisasi mitra jejaring Destinasi Pesisir Arunika."],
                    ['title' => '2. Maksud & Tujuan Kerja Sama', 'body' => $p->objective],
                    ['title' => '3. Ruang Lingkup Hak & Kewajiban', 'body' => $p->rights_obligations],
                    ['title' => '4. Masa Berlaku & Evaluasi', 'body' => 'Berlaku sejak ' . optional($p->starts_at)->format('d M Y') . ' hingga ' . optional($p->ends_at)->format('d M Y') . ' dengan evaluasi kinerja triwulanan melalui TourLink.'],
                ],
                'signers' => [
                    ['role' => 'Pihak Pengusul', 'name' => $p->proposer?->name, 'org' => 'Jejaring Destinasi Pesisir Arunika'],
                    ['role' => 'Mengetahui / Koordinator', 'name' => $cfg['signer2'], 'org' => 'DMO Arunika Coastal Forum'],
                ],
            ]);

            $p->update(['mou_number' => $cfg['num'], 'agreement_path' => $file['path']]);

            Document::create([
                'uploaded_by' => $dmoUser?->id ?? 1,
                'stakeholder_id' => $p->proposer_id,
                'partnership_id' => $p->id,
                'category' => 'mou',
                'document_number' => $cfg['num'],
                'title' => 'MoU: ' . $p->title,
                'description' => 'Dokumen Nota Kesepahaman resmi kemitraan multipihak Pesisir Arunika.',
                'document_date' => $p->starts_at,
                'file_path' => $file['path'],
                'original_name' => basename($file['path']),
                'mime_type' => $file['mime'],
                'file_size' => $file['size'],
            ]);
        }

        // 2. PKS (Perjanjian Kerja Sama) PDFs untuk 3 Program Kolaborasi
        $pksConfigs = [
            0 => ['num' => 'PKS/005/KARANG-BIRU/II/2026', 'file' => 'documents/pks/pks-ekowisata-karang-biru-2026.pdf'],
            1 => ['num' => 'PKS/012/KOP-UMKM/III/2026', 'file' => 'documents/pks/pks-rantai-pasok-chse-2026.pdf'],
            2 => ['num' => 'PKS/019/MANGROVE-TL/IV/2026', 'file' => 'documents/pks/pks-restorasi-mangrove-2026.pdf'],
        ];

        foreach ($pksConfigs as $idx => $cfg) {
            $prog = $programs->get($idx);
            if (! $prog) {
                continue;
            }
            $allocRows = $prog->allocations->map(fn ($a) => [
                $a->stakeholder?->name ?? '-',
                $a->resource_type,
                $a->contribution_description,
                'Rp ' . number_format((float) $a->allocated_amount, 0, ',', '.'),
            ])->all();

            $file = $gen->generatePdf($cfg['file'], [
                'title' => 'PKS - ' . $prog->title,
                'heading' => 'PERJANJIAN KERJA SAMA (PKS) OPERASIONAL PROGRAM',
                'docNumber' => $cfg['num'],
                'dateLabel' => optional($prog->starts_at)->format('d F Y') ?? '2026',
                'sections' => [
                    ['title' => '1. Identitas Program Kolaborasi', 'body' => "Program: {$prog->title}\nPenanggung Jawab (PIC): {$prog->lead?->name}\nTarget Capaian: {$prog->target}\nPagu Anggaran: Rp " . number_format((float) $prog->budget_limit, 0, ',', '.')],
                    ['title' => '2. Pembagian Sumber Daya & Kontribusi Mitra', 'table' => [
                        'headers' => ['Stakeholder', 'Jenis', 'Kontribusi', 'Alokasi'],
                        'rows' => $allocRows,
                    ]],
                    ['title' => '3. Ketentuan Pelaporan & Sanksi Administratif', 'body' => 'Setiap mitra wajib melaporkan realisasi progres dan mengunggah bukti pelaksanaan melalui modul Program Kolaborasi TourLink serta mengikuti audit internal CHSE & TBL.'],
                ],
                'signers' => [
                    ['role' => 'Penanggung Jawab Program', 'name' => $prog->lead?->name, 'org' => 'PIC Program Kolaborasi'],
                    ['role' => 'Koordinator Jejaring', 'name' => 'Bima Aditya', 'org' => 'DMO Arunika Coastal Forum'],
                ],
            ]);

            $prog->update(['pks_path' => $file['path']]);
            if ($prog->partnership) {
                $prog->partnership->update(['pks_number' => $cfg['num'], 'pks_path' => $file['path']]);
            }

            Document::create([
                'uploaded_by' => $dmoUser?->id ?? 1,
                'stakeholder_id' => $prog->lead_id,
                'partnership_id' => $prog->partnership_id,
                'program_id' => $prog->id,
                'category' => 'pks',
                'document_number' => $cfg['num'],
                'title' => 'PKS: ' . $prog->title,
                'description' => 'Perjanjian Kerja Sama teknis pembagian tugas, anggaran, dan target program.',
                'document_date' => $prog->starts_at ?? now(),
                'file_path' => $file['path'],
                'original_name' => basename($file['path']),
                'mime_type' => $file['mime'],
                'file_size' => $file['size'],
            ]);
        }

        // 3. Poster Kegiatan PNGs (High-res visual posters)
        $posterConfigs = [
            0 => [
                'file' => 'documents/posters/poster-ekowisata-karang-biru.png',
                'badge' => 'POSTER KEGIATAN 2026',
                'title' => 'Festival Ekowisata Bahari & Aksi Bersih Karang Biru',
                'subtitle' => 'Snorkeling Ramah Terumbu Karang, Edukasi Konservasi & Kuliner Pesisir 3H2M',
                'schedule' => 'Setiap Sabtu - Minggu | 07.30 - 16.00 WIB (Kuota 80 Pax/Hari)',
                'location' => 'Desa Wisata Karang Biru & Dermaga Gate 2 Arunika',
                'organizer' => 'Pokdarwis Karang Biru, Eco-Marine Tour, Paguyuban Homestay & DMO Arunika',
                'rgb' => [13, 148, 136],
                'photo' => 'images/arunika/karang-biru.jpg',
            ],
            1 => [
                'file' => 'documents/posters/poster-bazar-umkm-chse.png',
                'badge' => 'PROGRAM KEMITRAAN',
                'title' => 'Bazar Kuliner Pesisir & Klinik Standar CHSE Homestay',
                'subtitle' => 'Sinergi Rantai Pasok Pangan Lokal UMKM bersama 28 Unit Homestay Arunika',
                'schedule' => '18 - 20 Desember 2026 | 08.00 - 20.00 WIB',
                'location' => 'Pasar Wisata Pesisir Arunika Kav. 12',
                'organizer' => 'Koperasi UMKM Arunika, Paguyuban Homestay Nyaman & DMO Arunika',
                'rgb' => [217, 119, 6],
                'photo' => 'images/arunika/umkm-kuliner.jpg',
            ],
            2 => [
                'file' => 'documents/posters/poster-tanam-mangrove.png',
                'badge' => 'EDUWISATA & KONSERVASI',
                'title' => 'Gerakan Tanam 8.000 Bibit Mangrove Teluk Lestari',
                'subtitle' => 'Wisata Edukasi Sabuk Hijau Pesisir untuk Sekolah, Komunitas & Wisatawan',
                'schedule' => '26 Desember 2026 | 07.00 - 12.00 WIB',
                'location' => 'Dusun Muara Hijau, Kawasan Mangrove Teluk Arunika',
                'organizer' => 'Pokdarwis Mangrove Teluk Lestari, Jelajah Pesisir Tour & Bappeda Arunika',
                'rgb' => [22, 163, 74],
                'photo' => 'images/arunika/mangrove-teluk.jpg',
            ],
        ];

        foreach ($posterConfigs as $idx => $cfg) {
            $prog = $programs->get($idx);
            $file = $gen->generatePosterPng(
                $cfg['file'],
                $cfg['badge'],
                $cfg['title'],
                $cfg['subtitle'],
                $cfg['schedule'],
                $cfg['location'],
                $cfg['organizer'],
                $cfg['rgb'],
                $cfg['photo']
            );

            if ($prog) {
                $prog->update(['poster_path' => $file['path']]);
            }

            Document::create([
                'uploaded_by' => $pokUser?->id ?? ($dmoUser?->id ?? 1),
                'stakeholder_id' => $prog?->lead_id,
                'program_id' => $prog?->id,
                'category' => 'poster',
                'document_number' => 'PST-0' . ($idx + 1) . '/ARUNIKA/2026',
                'title' => 'Poster Kegiatan: ' . $cfg['title'],
                'description' => $cfg['subtitle'],
                'document_date' => now()->subDays(5 - $idx),
                'file_path' => $file['path'],
                'original_name' => basename($file['path']),
                'mime_type' => $file['mime'],
                'file_size' => $file['size'],
            ]);
        }

        // 4. Notulensi Rapat & Daftar Hadir PDF
        if ($meeting1 = $meetings->first()) {
            $notulensiFile = $gen->generatePdf('documents/notulensi/notulensi-rapat-q3-2026.pdf', [
                'title' => 'Notulensi Rapat Q3 2026',
                'heading' => 'NOTULENSI RAPAT KOORDINASI JEJARING DESTINASI',
                'docNumber' => 'NOT/009/DMO-ARUNIKA/XI/2026',
                'dateLabel' => $meeting1->scheduled_at->format('d F Y'),
                'sections' => [
                    ['title' => '1. Agenda Rapat', 'body' => $meeting1->agenda],
                    ['title' => '2. Daftar Perwakilan Hadir', 'table' => [
                        'headers' => ['Nama', 'Organisasi', 'Peran / Jabatan'],
                        'rows' => [
                            ['Bima Aditya', 'DMO Arunika Coastal Forum', 'Pimpinan Rapat'],
                            ['Dra. Ratna Sari', 'Dinas Pariwisata Kab. Pesisir Arunika', 'Pembina / Regulator'],
                            ['Hendra Wijaya', 'Pokdarwis Karang Biru', 'Ketua Pokdarwis'],
                            ['Siti Aminah', 'Koperasi UMKM Kuliner & Kriya', 'Ketua Koperasi'],
                            ['Dimas Nugroho', 'Arunika Eco-Marine Tour', 'Direktur Operasional'],
                            ['Dewi Lestari', 'Paguyuban Homestay Nyaman', 'Koordinator Homestay'],
                        ],
                    ]],
                    ['title' => '3. Ringkasan Pembahasan & Notulen', 'body' => $meeting1->minutes],
                    ['title' => '4. Keputusan & Tindak Lanjut', 'body' => $meeting1->decisions_summary],
                ],
                'signers' => [
                    ['role' => 'Notulis / Koordinator', 'name' => 'Bima Aditya', 'org' => 'DMO Arunika Coastal Forum'],
                    ['role' => 'Mengetahui', 'name' => 'Dra. Ratna Sari', 'org' => 'Dispar Kab. Pesisir Arunika'],
                ],
            ]);

            $meeting1->update(['minutes_file_path' => $notulensiFile['path']]);

            Document::create([
                'uploaded_by' => $dmoUser?->id ?? 1,
                'meeting_id' => $meeting1->id,
                'program_id' => $meeting1->program_id,
                'category' => 'notulensi',
                'document_number' => 'NOT/009/DMO-ARUNIKA/XI/2026',
                'title' => 'Notulensi: ' . $meeting1->title,
                'description' => 'Notulensi resmi, daftar hadir multipihak, dan keputusan tindak lanjut rapat Q3.',
                'document_date' => $meeting1->scheduled_at->toDateString(),
                'file_path' => $notulensiFile['path'],
                'original_name' => basename($notulensiFile['path']),
                'mime_type' => $notulensiFile['mime'],
                'file_size' => $notulensiFile['size'],
            ]);
        }

        // 5. Dokumen Kebijakan / Regulasi PDFs
        foreach ($policies as $idx => $pol) {
            $slug = 'policy-' . ($idx + 1) . '.pdf';
            $polFile = $gen->generatePdf('documents/policies/' . $slug, [
                'title' => $pol->title,
                'heading' => 'DOKUMEN KEBIJAKAN & TATA KELOLA DESTINASI',
                'docNumber' => $pol->reference,
                'dateLabel' => $pol->effective_at->format('d F Y'),
                'sections' => [
                    ['title' => '1. Ringkasan Regulasi / Kebijakan', 'body' => $pol->summary],
                    ['title' => '2. Status Implementasi & Policy Gap Analysis', 'body' => "Status Implementasi: {$pol->implementation_status}\nGap Analysis: {$pol->gap_analysis}"],
                    ['title' => '3. Skor Penilaian Tata Kelola', 'table' => [
                        'headers' => ['Governance', 'Accountability', 'Adaptive', 'Resilience'],
                        'rows' => [[$pol->governance_score, $pol->accountability_score, $pol->adaptive_score, $pol->resilience_score]],
                    ]],
                ],
                'signers' => [
                    ['role' => 'Pemilik Kebijakan', 'name' => $pol->owner?->name ?? 'Pemda Arunika', 'org' => 'Kabupaten Pesisir Arunika'],
                    ['role' => 'Verifikasi Jejaring', 'name' => 'Bima Aditya', 'org' => 'DMO Arunika'],
                ],
            ]);

            $pol->update(['document_path' => $polFile['path']]);

            Document::create([
                'uploaded_by' => $pemdaUser?->id ?? 1,
                'stakeholder_id' => $pol->owner_id,
                'policy_id' => $pol->id,
                'category' => 'kebijakan',
                'document_number' => $pol->reference,
                'title' => $pol->title,
                'description' => $pol->summary,
                'document_date' => $pol->effective_at,
                'file_path' => $polFile['path'],
                'original_name' => basename($polFile['path']),
                'mime_type' => $polFile['mime'],
                'file_size' => $polFile['size'],
            ]);
        }

        // 6. Bukti Laporan Progres Lapangan
        $evFile = $gen->generatePdf('documents/evidences/laporan-progres-arunika.pdf', [
            'title' => 'Laporan Progres Lapangan Pesisir Arunika',
            'heading' => 'BUKTI PELAKSANAAN & PROGRES PROGRAM KEMITRAAN',
            'docNumber' => 'LAP-PROG/018/ARUNIKA/2026',
            'dateLabel' => now()->format('d F Y'),
            'sections' => [
                ['title' => '1. Ringkasan Capaian Lapangan', 'body' => 'Dokumentasi realisasi pemasangan 6 pelampung tambat apung di zona inti Karang Biru, distribusi paket sarapan UMKM ke 24 homestay, dan penanaman 5.400 bibit mangrove di Teluk Lestari.'],
                ['title' => '2. Status Validasi', 'body' => 'Telah diverifikasi oleh DMO Arunika Coastal Forum dengan kelengkapan foto kegiatan dan daftar rekap wisatawan.'],
            ],
            'signers' => [
                ['role' => 'Pelapor Lapangan', 'name' => 'Hendra Wijaya', 'org' => 'Pokdarwis Karang Biru'],
                ['role' => 'Validator DMO', 'name' => 'Bima Aditya', 'org' => 'DMO Arunika'],
            ],
        ]);

        ProgressUpdate::query()->update(['evidence_path' => $evFile['path']]);

        Document::create([
            'uploaded_by' => $umkmUser?->id ?? 1,
            'program_id' => $programs->first()?->id,
            'category' => 'bukti_kegiatan',
            'document_number' => 'LAP-PROG/018/ARUNIKA/2026',
            'title' => 'Laporan Progres & Bukti Lapangan Program Ekowisata Arunika',
            'description' => 'Rekap bukti implementasi lapangan, serapan anggaran, dan dokumentasi mitra.',
            'document_date' => now()->subDays(3),
            'file_path' => $evFile['path'],
            'original_name' => basename($evFile['path']),
            'mime_type' => $evFile['mime'],
            'file_size' => $evFile['size'],
        ]);
    }
}
