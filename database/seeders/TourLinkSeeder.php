<?php

namespace Database\Seeders;

use App\Models\ActionItem;
use App\Models\Allocation;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\AuditLog;
use App\Models\Communication;
use App\Models\CommunicationReply;
use App\Models\Decision;
use App\Models\DssEvaluation;
use App\Models\Indicator;
use App\Models\InternalNotification;
use App\Models\Meeting;
use App\Models\Partnership;
use App\Models\PartnershipHistory;
use App\Models\PartnershipParty;
use App\Models\Policy;
use App\Models\Program;
use App\Models\ProgressUpdate;
use App\Models\Risk;
use App\Models\Role;
use App\Models\Stakeholder;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TourLinkSeeder extends Seeder
{
    public function run(): void
    {
        // 1. System Settings
        $settings = [
            [
                'key' => 'readiness_threshold_continue',
                'group' => 'dss',
                'label' => 'Ambang Readiness: Lanjutkan / Perluas',
                'value' => '75',
                'description' => 'Skor minimum (0-100) untuk rekomendasi Lanjutkan / Perluas Kemitraan.',
            ],
            [
                'key' => 'readiness_threshold_fix',
                'group' => 'dss',
                'label' => 'Ambang Readiness: Perbaiki & Rencana Aksi',
                'value' => '55',
                'description' => 'Skor minimum (0-100) sebelum masuk kategori Rancang Ulang Kemitraan.',
            ],
            [
                'key' => 'risk_threshold_high',
                'group' => 'risk',
                'label' => 'Ambang Skor Risiko Tinggi/Kritis',
                'value' => '15',
                'description' => 'Risk Score (Probability x Impact) >= nilai ini diklasifikasikan Tinggi/Kritis.',
            ],
            [
                'key' => 'risk_threshold_medium',
                'group' => 'risk',
                'label' => 'Ambang Skor Risiko Sedang',
                'value' => '8',
                'description' => 'Risk Score >= nilai ini dan < tinggi diklasifikasikan Sedang.',
            ],
            [
                'key' => 'dss_weights',
                'group' => 'dss',
                'label' => 'Bobot Kriteria DSS Weighted Sum Model (WSM)',
                'value' => json_encode([
                    'urgency' => 0.20,
                    'impact' => 0.25,
                    'feasibility' => 0.15,
                    'inclusivity' => 0.15,
                    'sustainability' => 0.15,
                    'resource_availability' => 0.10,
                ]),
                'description' => 'Total bobot ideal = 1.00 untuk perhitungan WSM Module 12.',
            ],
            [
                'key' => 'network_graph_mode',
                'group' => 'network',
                'label' => 'Karakteristik Graf Jejaring',
                'value' => 'undirected_weighted',
                'description' => 'Jejaring kemitraan dimodelkan sebagai graf tidak berarah (undirected) dan berbobot (weighted 1-5) untuk kohesi jejaring, serta relasi berarah pada alur proposal.',
            ],
            [
                'key' => 'destination_name',
                'group' => 'general',
                'label' => 'Nama Destinasi Studi Kasus',
                'value' => 'Jejaring Destinasi Pesisir Arunika',
                'description' => 'Nama destinasi utama untuk pembelajaran PAR 207.',
            ],
        ];

        foreach ($settings as $item) {
            SystemSetting::updateOrCreate(['key' => $item['key']], $item);
        }

        // 2. Roles (7 Role sesuai Use Case & Master Prompt)
        $rolesData = [
            ['code' => Role::ADMIN, 'name' => 'Administrator', 'description' => 'Pengelola akun, role, master data, parameter evaluasi, dan audit log.'],
            ['code' => Role::PEMDA, 'name' => 'Pemerintah Daerah', 'description' => 'Pengelola kebijakan, regulasi, dukungan anggaran, dan peninjau proposal strategis.'],
            ['code' => Role::DMO, 'name' => 'Destination Management Organization (DMO)', 'description' => 'Koordinator jejaring stakeholder, verifikator proposal, dan evaluator destinasi.'],
            ['code' => Role::POKDARWIS, 'name' => 'Kelompok Sadar Wisata (Pokdarwis)', 'description' => 'Mitra operasional berbasis masyarakat, kegiatan lokal, dan konservasi destinasi.'],
            ['code' => Role::UMKM, 'name' => 'UMKM Wisata', 'description' => 'Mitra operasional kuliner, kriya, oleh-oleh, dan rantai pasok lokal.'],
            ['code' => Role::OPERATOR_TUR, 'name' => 'Operator Tur', 'description' => 'Mitra operasional paket wisata terpadu, pemanduan, dan pemasaran destinasi.'],
            ['code' => Role::HOMESTAY, 'name' => 'Pengelola Homestay', 'description' => 'Mitra operasional akomodasi lokal dan penerapan standar layanan CHSE.'],
        ];

        $roles = [];
        foreach ($rolesData as $r) {
            $roles[$r['code']] = Role::updateOrCreate(['code' => $r['code']], $r);
        }

        // 3. Stakeholders - Studi Kasus Jejaring Destinasi Pesisir Arunika
        $stakeholdersData = [
            'dispar' => [
                'name' => 'Dinas Pariwisata & Ekraf Kab. Pesisir Arunika',
                'type' => 'pemda',
                'classification' => 'regulator',
                'contact' => 'dispar@arunika.go.id | (0281) 701100',
                'address' => 'Jl. Merdeka Pesisir No. 1, Teluk Arunika',
                'status' => 'verified',
                'capacity_score' => 88,
                'interest_score' => 85,
                'power_score' => 95,
                'chse_readiness_score' => 86.00,
                'description' => 'Regulator pariwisata daerah dan penanggung jawab dukungan APBD pengembangan destinasi pesisir.',
                'image_path' => 'images/arunika/rapat-dmo.jpg',
                'verified_at' => now()->subDays(90),
            ],
            'bappeda' => [
                'name' => 'Bappeda Kab. Pesisir Arunika',
                'type' => 'pemda',
                'classification' => 'regulator',
                'contact' => 'bappeda@arunika.go.id | (0281) 701120',
                'address' => 'Komplek Perkantoran Pemda Arunika Blok B',
                'status' => 'verified',
                'capacity_score' => 84,
                'interest_score' => 65,
                'power_score' => 90,
                'chse_readiness_score' => 80.00,
                'description' => 'Koordinator perencanaan pembangunan lintas sektor dan sinkronisasi tata ruang pesisir.',
                'image_path' => 'images/arunika/hero-arunika.jpg',
                'verified_at' => now()->subDays(85),
            ],
            'dmo' => [
                'name' => 'DMO Arunika Coastal Forum',
                'type' => 'dmo',
                'classification' => 'coordinator',
                'contact' => 'sekretariat@dmoarunika.org | 0811-2800-901',
                'address' => 'Arunika Tourism Hub, Jl. Pantai Timur Km 3',
                'status' => 'verified',
                'capacity_score' => 90,
                'interest_score' => 96,
                'power_score' => 82,
                'chse_readiness_score' => 91.50,
                'description' => 'Organisasi pengelola destinasi yang memfasilitasi kolaborasi multipihak dan verifikasi kemitraan.',
                'image_path' => 'images/arunika/rapat-dmo.jpg',
                'verified_at' => now()->subDays(88),
            ],
            'pokdarwis_karang' => [
                'name' => 'Pokdarwis Karang Biru Arunika',
                'type' => 'pokdarwis',
                'classification' => 'community',
                'contact' => 'karangbiru@arunika.id | 0812-3400-112',
                'address' => 'Desa Wisata Karang Biru, Pesisir Selatan',
                'status' => 'verified',
                'capacity_score' => 76,
                'interest_score' => 92,
                'power_score' => 64,
                'chse_readiness_score' => 78.40,
                'description' => 'Kelompok sadar wisata pengelola zona snorkeling, edukasi terumbu karang, dan kebersihan pantai.',
                'image_path' => 'images/arunika/karang-biru.jpg',
                'verified_at' => now()->subDays(75),
            ],
            'pokdarwis_mangrove' => [
                'name' => 'Pokdarwis Mangrove Teluk Lestari',
                'type' => 'pokdarwis',
                'classification' => 'community',
                'contact' => 'teluklestari@arunika.id | 0813-4500-221',
                'address' => 'Dusun Muara Hijau, Teluk Arunika',
                'status' => 'verified',
                'capacity_score' => 71,
                'interest_score' => 88,
                'power_score' => 46,
                'chse_readiness_score' => 74.20,
                'description' => 'Pengelola ekowisata tracking mangrove dan pembibitan pesisir berbasis masyarakat.',
                'image_path' => 'images/arunika/mangrove-teluk.jpg',
                'verified_at' => now()->subDays(70),
            ],
            'umkm_koperasi' => [
                'name' => 'Koperasi UMKM Kuliner & Kriya Arunika',
                'type' => 'umkm',
                'classification' => 'operational',
                'contact' => 'koperasi@umkmarunika.id | 0815-7700-330',
                'address' => 'Pasar Wisata Pesisir Arunika Kav. 12',
                'status' => 'verified',
                'capacity_score' => 74,
                'interest_score' => 89,
                'power_score' => 58,
                'chse_readiness_score' => 76.80,
                'description' => 'Menghimpun 42 pelaku UMKM kuliner olahan laut, kerajinan kerang ramah lingkungan, dan suvenir.',
                'image_path' => 'images/arunika/umkm-kuliner.jpg',
                'verified_at' => now()->subDays(65),
            ],
            'umkm_tenun' => [
                'name' => 'Sentra Tenun & Olahan Pesisir Mina Jaya',
                'type' => 'umkm',
                'classification' => 'operational',
                'contact' => 'minajaya@arunika.id | 0816-8800-441',
                'address' => 'Kampung Nelayan Barat No. 18',
                'status' => 'verified',
                'capacity_score' => 62,
                'interest_score' => 78,
                'power_score' => 38,
                'chse_readiness_score' => 68.50,
                'description' => 'Kelompok perajin tenun motif bahari dan pemasok bahan pangan lokal ke homestay.',
                'image_path' => 'images/arunika/umkm-kuliner.jpg',
                'verified_at' => now()->subDays(60),
            ],
            'op_ecomarine' => [
                'name' => 'Arunika Eco-Marine Tour & Diving',
                'type' => 'operator_tur',
                'classification' => 'operational',
                'contact' => 'hello@arunikaecomarine.com | 0811-9900-552',
                'address' => 'Dermaga Wisata Arunika Gate 2',
                'status' => 'verified',
                'capacity_score' => 85,
                'interest_score' => 84,
                'power_score' => 72,
                'chse_readiness_score' => 88.00,
                'description' => 'Operator wisata bahari bersertifikat pemandu selam yang menghubungkan wisatawan dengan paket desa.',
                'image_path' => 'images/arunika/karang-biru.jpg',
                'verified_at' => now()->subDays(72),
            ],
            'op_jelajah' => [
                'name' => 'Jelajah Pesisir Adventure Tour',
                'type' => 'operator_tur',
                'classification' => 'operational',
                'contact' => 'ops@jelajaharunika.id | 0812-6600-773',
                'address' => 'Jl. Tanjung Indah No. 45',
                'status' => 'verified',
                'capacity_score' => 73,
                'interest_score' => 72,
                'power_score' => 49,
                'chse_readiness_score' => 79.00,
                'description' => 'Operator tur darat & budaya yang memasarkan paket eduwisata mangrove dan kuliner.',
                'image_path' => 'images/arunika/hero-arunika.jpg',
                'verified_at' => now()->subDays(55),
            ],
            'hs_paguyuban' => [
                'name' => 'Paguyuban Homestay Nyaman Arunika',
                'type' => 'homestay',
                'classification' => 'operational',
                'contact' => 'info@homestayarunika.id | 0817-5500-884',
                'address' => 'Zona Kampung Wisata Karang Biru',
                'status' => 'verified',
                'capacity_score' => 78,
                'interest_score' => 86,
                'power_score' => 61,
                'chse_readiness_score' => 82.40,
                'description' => 'Asosiasi 28 unit homestay warga dengan standar kebersihan, keamanan, dan sarapan lokal.',
                'image_path' => 'images/arunika/homestay-arunika.jpg',
                'verified_at' => now()->subDays(68),
            ],
            'hs_pondok' => [
                'name' => 'Pondok Pesisir Eco-Homestay',
                'type' => 'homestay',
                'classification' => 'operational',
                'contact' => 'pondok@arunika.id | 0818-4400-995',
                'address' => 'Jl. Kelapa Hijau No. 9, Teluk Lestari',
                'status' => 'pending',
                'capacity_score' => 58,
                'interest_score' => 45,
                'power_score' => 32,
                'chse_readiness_score' => 61.00,
                'description' => 'Akomodasi baru berbasis ramah lingkungan yang sedang mengajukan verifikasi mitra.',
                'image_path' => 'images/arunika/homestay-arunika.jpg',
                'verified_at' => null,
            ],
        ];

        $stakeholders = [];
        foreach ($stakeholdersData as $key => $data) {
            $stakeholders[$key] = Stakeholder::updateOrCreate(['name' => $data['name']], $data);
        }

        // 4. Users (termasuk username 'user' + 7 akun tiap role, password default: 1234567890)
        $defaultPassword = Hash::make('1234567890');
        $usersData = [
            [
                'username' => 'user',
                'name' => 'Administrator TourLink (user)',
                'email' => 'user@tourlink.test',
                'role_id' => $roles[Role::ADMIN]->id,
                'stakeholder_id' => null,
                'status' => 'active',
            ],
            [
                'username' => 'admin',
                'name' => 'Raka Pratama (Admin Sistem)',
                'email' => 'admin@tourlink.test',
                'role_id' => $roles[Role::ADMIN]->id,
                'stakeholder_id' => null,
                'status' => 'active',
            ],
            [
                'username' => 'pemda',
                'name' => 'Dra. Ratna Sari (Dispar Arunika)',
                'email' => 'pemda@tourlink.test',
                'role_id' => $roles[Role::PEMDA]->id,
                'stakeholder_id' => $stakeholders['dispar']->id,
                'status' => 'active',
            ],
            [
                'username' => 'dmo',
                'name' => 'Bima Aditya (Koordinator DMO)',
                'email' => 'dmo@tourlink.test',
                'role_id' => $roles[Role::DMO]->id,
                'stakeholder_id' => $stakeholders['dmo']->id,
                'status' => 'active',
            ],
            [
                'username' => 'pokdarwis',
                'name' => 'Hendra Wijaya (Pokdarwis Karang Biru)',
                'email' => 'pokdarwis@tourlink.test',
                'role_id' => $roles[Role::POKDARWIS]->id,
                'stakeholder_id' => $stakeholders['pokdarwis_karang']->id,
                'status' => 'active',
            ],
            [
                'username' => 'umkm',
                'name' => 'Siti Aminah (Koperasi UMKM)',
                'email' => 'umkm@tourlink.test',
                'role_id' => $roles[Role::UMKM]->id,
                'stakeholder_id' => $stakeholders['umkm_koperasi']->id,
                'status' => 'active',
            ],
            [
                'username' => 'operator',
                'name' => 'Dimas Nugroho (Eco-Marine Tour)',
                'email' => 'operator@tourlink.test',
                'role_id' => $roles[Role::OPERATOR_TUR]->id,
                'stakeholder_id' => $stakeholders['op_ecomarine']->id,
                'status' => 'active',
            ],
            [
                'username' => 'homestay',
                'name' => 'Dewi Lestari (Paguyuban Homestay)',
                'email' => 'homestay@tourlink.test',
                'role_id' => $roles[Role::HOMESTAY]->id,
                'stakeholder_id' => $stakeholders['hs_paguyuban']->id,
                'status' => 'active',
            ],
        ];

        $users = [];
        foreach ($usersData as $u) {
            $users[$u['username']] = User::updateOrCreate(
                ['username' => $u['username']],
                array_merge($u, ['password' => $defaultPassword, 'email_verified_at' => now()])
            );
        }

        // 5. Policies (Module 10)
        $policy1 = Policy::updateOrCreate(
            ['reference' => 'PERBUP-ARUNIKA-04/2026'],
            [
                'owner_id' => $stakeholders['dispar']->id,
                'title' => 'Peraturan Tata Kelola Ekowisata & Daya Dukung Pesisir Arunika',
                'category' => 'regulation',
                'summary' => 'Mengatur kuota kunjungan zona karang, keterlibatan masyarakat lokal minimal 60%, dan pelaporan dampak lingkungan triwulanan.',
                'effective_at' => '2026-01-15',
                'status' => 'active',
                'implementation_status' => 'in_progress',
                'gap_analysis' => 'Kepatuhan pencatatan kuota perahu wisata di zona selatan baru mencapai 72% akibat keterbatasan log digital dermaga.',
                'governance_score' => 82,
                'accountability_score' => 79,
                'adaptive_score' => 76,
                'resilience_score' => 78,
            ]
        );

        $policy2 = Policy::updateOrCreate(
            ['reference' => 'KEPKADIS-CHSE-11/2026'],
            [
                'owner_id' => $stakeholders['dispar']->id,
                'title' => 'Pedoman Evaluasi Internal CHSE & Rantai Pasok Lokal Destinasi',
                'category' => 'chse_standard',
                'summary' => 'Mewajibkan evaluasi internal CHSE berkala bagi homestay, UMKM kuliner, dan operator tur serta penyerapan minimal 50% bahan baku lokal.',
                'effective_at' => '2026-03-01',
                'status' => 'active',
                'implementation_status' => 'implemented',
                'gap_analysis' => 'Pengelola homestay baru memerlukan pendampingan sanitasi air bersih dan pelabelan alergen kuliner lokal.',
                'governance_score' => 86,
                'accountability_score' => 84,
                'adaptive_score' => 81,
                'resilience_score' => 83,
            ]
        );

        $policy3 = Policy::updateOrCreate(
            ['reference' => 'MOU-BAPPEDA-02/2026'],
            [
                'owner_id' => $stakeholders['bappeda']->id,
                'title' => 'Kebijakan Sinergi Infrastruktur Hijau & Pemasaran Terpadu Pesisir',
                'category' => 'budget_policy',
                'summary' => 'Skema co-funding antara Pemda, DMO, dan operator tur untuk rehabilitasi mangrove dan jalur interpretasi wisata.',
                'effective_at' => '2026-04-10',
                'status' => 'active',
                'implementation_status' => 'in_progress',
                'gap_analysis' => 'Sinkronisasi jadwal pencairan anggaran hibah dengan musim puncak kunjungan masih perlu percepatan 3 minggu.',
                'governance_score' => 80,
                'accountability_score' => 83,
                'adaptive_score' => 74,
                'resilience_score' => 77,
            ]
        );

        // 6. Partnerships & Parties & Histories
        $p1 = Partnership::updateOrCreate(
            ['title' => 'Kemitraan Paket Ekowisata Terpadu Karang Biru & Eco-Marine'],
            [
                'proposer_id' => $stakeholders['pokdarwis_karang']->id,
                'reviewed_by' => $users['dmo']->id,
                'objective' => 'Mengintegrasikan wisata snorkeling ramah karang dengan akomodasi homestay warga dan kuliner UMKM lokal dalam satu paket 3H2M.',
                'partnership_type' => 'co_management',
                'rights_obligations' => 'Pokdarwis menjaga zona konservasi & pemandu lokal; Operator Tur memasarkan paket & menjamin standar keselamatan laut; Homestay & UMKM menyediakan akomodasi serta konsumsi lokal.',
                'expected_benefits' => 'Peningkatan lama tinggal wisatawan menjadi 2,6 malam dan pemerataan pendapatan ke 28 homestay serta 42 UMKM.',
                'initial_risks' => 'Overcrowding saat akhir pekan dan fluktuasi pasokan ikan segar saat musim angin barat.',
                'status' => Partnership::STATUS_ACTIVE,
                'review_notes' => 'Proposal lengkap, indikator dampak sosial-lingkungan jelas, dan selaras dengan Perbup Tata Kelola Pesisir.',
                'agreement_path' => 'docs/mou/mou-karang-biru-2026.pdf',
                'starts_at' => '2026-02-01',
                'ends_at' => '2027-01-31',
                'revision_count' => 0,
            ]
        );

        $p1Parties = [
            ['stakeholder_id' => $stakeholders['pokdarwis_karang']->id, 'role_in_partnership' => 'proposer', 'relationship_type' => 'conservation', 'relationship_strength' => 5, 'approval_status' => 'approved', 'approved_by' => $users['pokdarwis']->id],
            ['stakeholder_id' => $stakeholders['op_ecomarine']->id, 'role_in_partnership' => 'partner', 'relationship_type' => 'co_marketing', 'relationship_strength' => 5, 'approval_status' => 'approved', 'approved_by' => $users['operator']->id],
            ['stakeholder_id' => $stakeholders['hs_paguyuban']->id, 'role_in_partnership' => 'partner', 'relationship_type' => 'supply_chain', 'relationship_strength' => 4, 'approval_status' => 'approved', 'approved_by' => $users['homestay']->id],
            ['stakeholder_id' => $stakeholders['umkm_koperasi']->id, 'role_in_partnership' => 'partner', 'relationship_type' => 'supply_chain', 'relationship_strength' => 4, 'approval_status' => 'approved', 'approved_by' => $users['umkm']->id],
            ['stakeholder_id' => $stakeholders['dmo']->id, 'role_in_partnership' => 'coordinator', 'relationship_type' => 'governance', 'relationship_strength' => 4, 'approval_status' => 'approved', 'approved_by' => $users['dmo']->id],
            ['stakeholder_id' => $stakeholders['dispar']->id, 'role_in_partnership' => 'approver', 'relationship_type' => 'governance', 'relationship_strength' => 3, 'approval_status' => 'approved', 'approved_by' => $users['pemda']->id],
        ];
        foreach ($p1Parties as $party) {
            PartnershipParty::updateOrCreate(
                ['partnership_id' => $p1->id, 'stakeholder_id' => $party['stakeholder_id']],
                array_merge($party, ['requires_approval' => true, 'approved_at' => now()->subDays(60)])
            );
        }

        $p2 = Partnership::updateOrCreate(
            ['title' => 'Kemitraan Rantai Pasok Kuliner Lokal & Standarisasi CHSE Homestay'],
            [
                'proposer_id' => $stakeholders['umkm_koperasi']->id,
                'reviewed_by' => $users['dmo']->id,
                'objective' => 'Membangun rantai pasok bahan pangan lokal antara UMKM/nelayan dengan jaringan homestay sekaligus penerapan evaluasi CHSE internal.',
                'partnership_type' => 'supply_chain',
                'rights_obligations' => 'UMKM memasok paket sarapan dan produk kriya terstandar higienis; Homestay memprioritaskan produk lokal dan mengisi evaluasi CHSE bulanan.',
                'expected_benefits' => 'Pengurangan kebocoran ekonomi (economic leakage) sebesar 22% dan peningkatan skor CHSE rata-rata menjadi >= 82.',
                'initial_risks' => 'Ketidakkonsistenan jadwal pengiriman pagi dan standar kemasan ramah lingkungan.',
                'status' => Partnership::STATUS_ACTIVE,
                'review_notes' => 'Disetujui DMO dan Pemda untuk program percontohan rantai pasok lokal.',
                'agreement_path' => 'docs/mou/mou-rantai-pasok-chse-2026.pdf',
                'starts_at' => '2026-03-15',
                'ends_at' => '2027-03-14',
                'revision_count' => 1,
            ]
        );

        $p2Parties = [
            ['stakeholder_id' => $stakeholders['umkm_koperasi']->id, 'role_in_partnership' => 'proposer', 'relationship_type' => 'supply_chain', 'relationship_strength' => 5, 'approval_status' => 'approved', 'approved_by' => $users['umkm']->id],
            ['stakeholder_id' => $stakeholders['hs_paguyuban']->id, 'role_in_partnership' => 'partner', 'relationship_type' => 'supply_chain', 'relationship_strength' => 5, 'approval_status' => 'approved', 'approved_by' => $users['homestay']->id],
            ['stakeholder_id' => $stakeholders['umkm_tenun']->id, 'role_in_partnership' => 'partner', 'relationship_type' => 'supply_chain', 'relationship_strength' => 3, 'approval_status' => 'approved', 'approved_by' => $users['umkm']->id],
            ['stakeholder_id' => $stakeholders['dmo']->id, 'role_in_partnership' => 'coordinator', 'relationship_type' => 'capacity_building', 'relationship_strength' => 4, 'approval_status' => 'approved', 'approved_by' => $users['dmo']->id],
        ];
        foreach ($p2Parties as $party) {
            PartnershipParty::updateOrCreate(
                ['partnership_id' => $p2->id, 'stakeholder_id' => $party['stakeholder_id']],
                array_merge($party, ['requires_approval' => true, 'approved_at' => now()->subDays(45)])
            );
        }

        $p3 = Partnership::updateOrCreate(
            ['title' => 'Program Konservasi Mangrove & Eduwisata Teluk Lestari'],
            [
                'proposer_id' => $stakeholders['pokdarwis_mangrove']->id,
                'reviewed_by' => $users['dmo']->id,
                'objective' => 'Rehabilitasi 12 hektar sabuk hijau mangrove melalui paket wisata tanam bibit bersama operator tur dan dukungan Pemda.',
                'partnership_type' => 'conservation',
                'rights_obligations' => 'Pokdarwis menyediakan bibit & pemandu edukasi; Operator Jelajah membawa wisatawan edukatif; Bappeda & Dispar mendukung papan interpretasi.',
                'expected_benefits' => 'Penyerapan karbon pesisir, perlindungan abrasi, dan pendapatan tambahan Rp 85 juta/tahun bagi kelompok pengelola.',
                'initial_risks' => 'Pasang surut ekstrem dan rendahnya tingkat hidup bibit tanpa monitoring mingguan.',
                'status' => Partnership::STATUS_ACTIVE,
                'review_notes' => 'Terverifikasi layak dan aktif dengan dukungan kebijakan sinergi hijau.',
                'agreement_path' => 'docs/mou/mou-mangrove-teluk-2026.pdf',
                'starts_at' => '2026-04-01',
                'ends_at' => '2027-04-01',
                'revision_count' => 0,
            ]
        );

        $p3Parties = [
            ['stakeholder_id' => $stakeholders['pokdarwis_mangrove']->id, 'role_in_partnership' => 'proposer', 'relationship_type' => 'conservation', 'relationship_strength' => 5, 'approval_status' => 'approved', 'approved_by' => $users['pokdarwis']->id],
            ['stakeholder_id' => $stakeholders['op_jelajah']->id, 'role_in_partnership' => 'partner', 'relationship_type' => 'co_marketing', 'relationship_strength' => 4, 'approval_status' => 'approved', 'approved_by' => $users['operator']->id],
            ['stakeholder_id' => $stakeholders['bappeda']->id, 'role_in_partnership' => 'approver', 'relationship_type' => 'infrastructure', 'relationship_strength' => 3, 'approval_status' => 'approved', 'approved_by' => $users['pemda']->id],
            ['stakeholder_id' => $stakeholders['dmo']->id, 'role_in_partnership' => 'coordinator', 'relationship_type' => 'governance', 'relationship_strength' => 4, 'approval_status' => 'approved', 'approved_by' => $users['dmo']->id],
        ];
        foreach ($p3Parties as $party) {
            PartnershipParty::updateOrCreate(
                ['partnership_id' => $p3->id, 'stakeholder_id' => $party['stakeholder_id']],
                array_merge($party, ['requires_approval' => true, 'approved_at' => now()->subDays(30)])
            );
        }

        // Proposal 4: Menunggu persetujuan pihak (untuk demo workflow approval!)
        $p4 = Partnership::updateOrCreate(
            ['title' => 'Integrasi Wisata Budaya Tenun Mina Jaya & Jelajah Pesisir'],
            [
                'proposer_id' => $stakeholders['op_jelajah']->id,
                'reviewed_by' => $users['dmo']->id,
                'objective' => 'Membuka rute tur setengah hari ke sentra tenun pesisir dan Pondok Pesisir Eco-Homestay.',
                'partnership_type' => 'co_marketing',
                'rights_obligations' => 'Operator Tur menjamin minimal 4 grup/bulan; Sentra Tenun menyiapkan workshop menenun interaktif.',
                'expected_benefits' => 'Diversifikasi atraksi non-pantai dan peningkatan penjualan produk tenun lokal sebesar 30%.',
                'initial_risks' => 'Keterbatasan kapasitas ruang workshop saat musim liburan.',
                'status' => Partnership::STATUS_PENDING_APPROVALS,
                'review_notes' => 'Verifikasi DMO lolos. Menunggu persetujuan seluruh pihak terkait.',
                'starts_at' => '2026-12-15',
                'ends_at' => '2027-12-14',
                'revision_count' => 0,
            ]
        );
        PartnershipParty::updateOrCreate(
            ['partnership_id' => $p4->id, 'stakeholder_id' => $stakeholders['op_jelajah']->id],
            ['role_in_partnership' => 'proposer', 'relationship_type' => 'co_marketing', 'relationship_strength' => 4, 'requires_approval' => true, 'approval_status' => 'approved', 'approved_by' => $users['operator']->id, 'approved_at' => now()->subDays(3)]
        );
        PartnershipParty::updateOrCreate(
            ['partnership_id' => $p4->id, 'stakeholder_id' => $stakeholders['umkm_tenun']->id],
            ['role_in_partnership' => 'partner', 'relationship_type' => 'capacity_building', 'relationship_strength' => 3, 'requires_approval' => true, 'approval_status' => 'pending']
        );
        PartnershipParty::updateOrCreate(
            ['partnership_id' => $p4->id, 'stakeholder_id' => $stakeholders['dispar']->id],
            ['role_in_partnership' => 'approver', 'relationship_type' => 'governance', 'relationship_strength' => 3, 'requires_approval' => true, 'approval_status' => 'pending']
        );

        // Proposal 5: Diajukan menunggu verifikasi DMO
        $p5 = Partnership::updateOrCreate(
            ['title' => 'Penguatan Standar CHSE & Pemasaran Digital Homestay Teluk Lestari'],
            [
                'proposer_id' => $stakeholders['hs_paguyuban']->id,
                'objective' => 'Pendampingan penerapan protokol CHSE dan sistem reservasi bersama untuk klaster homestay Teluk Lestari.',
                'partnership_type' => 'capacity_building',
                'rights_obligations' => 'Paguyuban Homestay mengoordinir audit internal; DMO memberikan pelatihan mutu layanan.',
                'expected_benefits' => 'Tingkat hunian homestay meningkat 20% dengan kepuasan tamu >= 85%.',
                'initial_risks' => 'Kesenjangan literasi digital pengelola homestay senior.',
                'status' => Partnership::STATUS_SUBMITTED,
                'starts_at' => '2027-01-01',
                'ends_at' => '2027-12-31',
                'revision_count' => 0,
            ]
        );
        PartnershipParty::updateOrCreate(
            ['partnership_id' => $p5->id, 'stakeholder_id' => $stakeholders['hs_paguyuban']->id],
            ['role_in_partnership' => 'proposer', 'relationship_type' => 'capacity_building', 'relationship_strength' => 4, 'requires_approval' => true, 'approval_status' => 'approved', 'approved_by' => $users['homestay']->id, 'approved_at' => now()->subDay()]
        );
        PartnershipParty::updateOrCreate(
            ['partnership_id' => $p5->id, 'stakeholder_id' => $stakeholders['dmo']->id],
            ['role_in_partnership' => 'coordinator', 'relationship_type' => 'governance', 'relationship_strength' => 4, 'requires_approval' => true, 'approval_status' => 'pending']
        );

        // Partnership Histories
        if (PartnershipHistory::count() === 0) {
            PartnershipHistory::insert([
                ['partnership_id' => $p1->id, 'changed_by' => $users['pokdarwis']->id, 'action' => 'submitted', 'from_status' => 'draft', 'to_status' => 'submitted', 'notes' => 'Pengajuan awal proposal paket ekowisata terpadu.', 'created_at' => now()->subDays(70)],
                ['partnership_id' => $p1->id, 'changed_by' => $users['dmo']->id, 'action' => 'verified', 'from_status' => 'submitted', 'to_status' => 'pending_approvals', 'notes' => 'Verifikasi DMO lolos seluruh kelengkapan.', 'created_at' => now()->subDays(65)],
                ['partnership_id' => $p1->id, 'changed_by' => $users['pemda']->id, 'action' => 'activated', 'from_status' => 'pending_approvals', 'to_status' => 'active', 'notes' => 'Seluruh 6 pihak menyetujui MoU kemitraan.', 'created_at' => now()->subDays(60)],
                ['partnership_id' => $p4->id, 'changed_by' => $users['dmo']->id, 'action' => 'verified', 'from_status' => 'submitted', 'to_status' => 'pending_approvals', 'notes' => 'Lolos verifikasi kelengkapan oleh DMO.', 'created_at' => now()->subDays(3)],
            ]);
        }

        // 7. Programs (Module 4)
        $prog1 = Program::updateOrCreate(
            ['title' => 'Paket Ekowisata Bahari & Konservasi Terumbu Karang Arunika'],
            [
                'partnership_id' => $p1->id,
                'policy_id' => $policy1->id,
                'lead_id' => $stakeholders['pokdarwis_karang']->id,
                'description' => 'Pelaksanaan tur snorkeling ramah karang, pelatihan pemandu lokal, dan integrasi menginap di homestay warga.',
                'target' => '1.200 wisatawan bertanggung jawab & 15 kelompok pemandu tersertifikasi internal',
                'starts_at' => '2026-02-15',
                'due_at' => '2026-12-20',
                'status' => 'active',
                'budget_limit' => 250000000,
                'output_summary' => '840 wisatawan telah dilayani melalui 48 trip ramah lingkungan.',
                'outcome_summary' => 'Kualitas tutupan karang zona inti terjaga dan pendapatan homestay naik 28%.',
                'cover_image_path' => 'images/arunika/karang-biru.jpg',
            ]
        );

        $prog2 = Program::updateOrCreate(
            ['title' => 'Digitalisasi Rantai Pasok Kuliner Lokal & Evaluasi CHSE Homestay'],
            [
                'partnership_id' => $p2->id,
                'policy_id' => $policy2->id,
                'lead_id' => $stakeholders['umkm_koperasi']->id,
                'description' => 'Penyaluran paket sarapan lokal dan suvenir kriya ke 28 homestay disertai audit internal CHSE.',
                'target' => 'Minimal 65% belanja logistik homestay terserap dari UMKM lokal & skor CHSE >= 80',
                'starts_at' => '2026-03-20',
                'due_at' => '2026-12-30',
                'status' => 'active',
                'budget_limit' => 160000000,
                'output_summary' => '24 dari 28 homestay aktif menggunakan pasokan pangan koperasi UMKM.',
                'outcome_summary' => 'Perputaran ekonomi lokal di klaster Karang Biru meningkat Rp 42 juta/bulan.',
                'cover_image_path' => 'images/arunika/umkm-kuliner.jpg',
            ]
        );

        $prog3 = Program::updateOrCreate(
            ['title' => 'Restorasi Sabuk Hijau Mangrove & Jalur Interpretasi Teluk Lestari'],
            [
                'partnership_id' => $p3->id,
                'policy_id' => $policy3->id,
                'lead_id' => $stakeholders['pokdarwis_mangrove']->id,
                'description' => 'Penanaman 8.000 bibit mangrove, pembangunan papan edukasi ekologi, dan paket eduwisata sekolah.',
                'target' => '8.000 bibit tertanam dengan survival rate >= 80%',
                'starts_at' => '2026-04-15',
                'due_at' => '2027-02-28',
                'status' => 'active',
                'budget_limit' => 180000000,
                'output_summary' => '5.400 bibit telah ditanam bersama 14 rombongan wisata edukasi.',
                'outcome_summary' => 'Tingkat keterlibatan pemuda pesisir sebagai pemandu ekowisata mencapai 22 orang.',
                'cover_image_path' => 'images/arunika/mangrove-teluk.jpg',
            ]
        );

        // 8. Allocations & Progress Updates (Module 4 & Module 6)
        $allocData = [
            // Program 1 (total allocated <= 250M)
            [$prog1->id, $stakeholders['dispar']->id, 'budget', 'Hibah infrastruktur tambat apung ramah karang', 100000000, 95000000, 82000000, 35000000, 'Peningkatan retensi destinasi & citra tata kelola', 85, 'Pemasangan 6 pelampung tambat apung selesai dan teruji.'],
            [$prog1->id, $stakeholders['pokdarwis_karang']->id, 'human_resource', 'Tenaga pemandu konservasi & patroli zona karang', 55000000, 50000000, 44000000, 72000000, 'Pendapatan jasa pemanduan & tiket konservasi masyarakat', 82, '14 pemandu lokal aktif bertugas terjadwal setiap akhir pekan.'],
            [$prog1->id, $stakeholders['op_ecomarine']->id, 'facility', 'Kapal wisata ramah lingkungan & alat snorkeling', 60000000, 55000000, 50000000, 88000000, 'Penjualan paket tur bahari terpadu', 88, '48 trip terlaksana dengan nol insiden keselamatan laut.'],
            [$prog1->id, $stakeholders['hs_paguyuban']->id, 'facility', 'Penyediaan kamar homestay paket 3H2M', 45000000, 40000000, 34000000, 64000000, 'Okupansi kamar homestay anggota paguyuban', 79, 'Rata-rata okupansi akhir pekan naik menjadi 74%.'],
            // Program 2 (total allocated <= 160M)
            [$prog2->id, $stakeholders['umkm_koperasi']->id, 'in_kind', 'Produksi paket sarapan lokal & kemasan ramah lingkungan', 70000000, 65000000, 54000000, 78000000, 'Omzet penjualan produk kuliner & kriya ke homestay', 76, 'Distribusi harian berjalan di 24 homestay; evaluasi kemasan tahap II.'],
            [$prog2->id, $stakeholders['hs_paguyuban']->id, 'facility', 'Peningkatan fasilitas sanitasi & standar CHSE kamar', 55000000, 50000000, 41000000, 48000000, 'Peningkatan tarif wajar & kepuasan tamu', 72, '20 homestay lulus checklist kebersihan air dan ventilasi.'],
            [$prog2->id, $stakeholders['dmo']->id, 'human_resource', 'Pendampingan & audit internal CHSE', 35000000, 32000000, 29000000, 18000000, 'Penguatan tata kelola standar destinasi', 84, 'Audit internal putaran 1 selesai untuk seluruh unit terdaftar.'],
            // Program 3 (total allocated <= 180M)
            [$prog3->id, $stakeholders['pokdarwis_mangrove']->id, 'human_resource', 'Pembibitan & pendampingan wisata tanam mangrove', 75000000, 70000000, 48000000, 41000000, 'Honorarium pemandu & kas konservasi desa', 64, '5.400 bibit tertanam; perlu penguatan pagar pelindung ombak di sektor timur.'],
            [$prog3->id, $stakeholders['op_jelajah']->id, 'in_kind', 'Promosi & integrasi paket wisata sekolah', 50000000, 45000000, 32000000, 52000000, 'Margin paket wisata edukasi', 68, '14 grup sekolah/kampus telah berkunjung sepanjang semester ini.'],
            [$prog3->id, $stakeholders['bappeda']->id, 'budget', 'Dukungan jalur kayu interpretasi & papan edukasi', 60000000, 55000000, 36000000, 22000000, 'Nilai aset publik ekowisata', 60, 'Pengadaan papan informasi selesai 60%, menunggu pemasangan tahap akhir.'],
        ];

        foreach ($allocData as [$programId, $stakeholderId, $rtype, $desc, $req, $allocAmt, $real, $ben, $benNotes, $pct, $progNote]) {
            $allocation = Allocation::updateOrCreate(
                ['program_id' => $programId, 'stakeholder_id' => $stakeholderId],
                [
                    'resource_type' => $rtype,
                    'contribution_description' => $desc,
                    'requested_amount' => $req,
                    'allocated_amount' => $allocAmt,
                    'realized_amount' => $real,
                    'benefit_amount' => $ben,
                    'benefit_notes' => $benNotes,
                ]
            );

            if ($allocation->progressUpdates()->count() === 0) {
                ProgressUpdate::create([
                    'allocation_id' => $allocation->id,
                    'submitted_by' => $users['dmo']->id,
                    'reported_at' => now()->subDays(7),
                    'progress_pct' => $pct,
                    'notes' => $progNote,
                    'evidence_path' => 'evidences/laporan-progres-arunika.pdf',
                    'validation_status' => 'validated',
                    'validated_by' => $users['dmo']->id,
                    'validated_at' => now()->subDays(5),
                ]);
            }
        }

        // 9. Risks (Module 7)
        $risksData = [
            [$prog1->id, $stakeholders['pokdarwis_karang']->id, 'environmental', 'Kerusakan terumbu karang akibat jangkar kapal dan kepadatan wisatawan saat akhir pekan panjang.', 4, 5, 'Penerapan kuota harian 80 orang/hari, pelampung tambat wajib, dan briefing wajib sebelum snorkeling.', 2, 4, 'mitigating'],
            [$prog1->id, $stakeholders['op_ecomarine']->id, 'operational', 'Gelombang tinggi musiman berpotensi menunda jadwal trip laut.', 3, 4, 'Menyiapkan rute alternatif wisata darat/mangrove dan protokol pemantauan BMKG harian.', 2, 3, 'monitored'],
            [$prog2->id, $stakeholders['umkm_koperasi']->id, 'financial', 'Keterlambatan pembayaran dan fluktuasi harga bahan baku ikan laut.', 3, 3, 'Kontrak harga tetap triwulanan dengan nelayan mitra dan cadangan modal kerja koperasi.', 2, 2, 'mitigating'],
            [$prog2->id, $stakeholders['hs_paguyuban']->id, 'social', 'Ketimpangan keterlibatan homestay pinggiran dibanding zona pantai utama.', 4, 4, 'Sistem rotasi distribusi tamu dan pendampingan peningkatan kualitas kamar di zona penyangga.', 2, 3, 'open'],
            [$prog3->id, $stakeholders['pokdarwis_mangrove']->id, 'environmental', 'Abrasi pasang surut merusak bibit mangrove muda usia < 3 bulan.', 4, 4, 'Pemasangan pemecah ombak bambu sementara dan penyulaman rutin setiap 2 minggu.', 2, 3, 'mitigating'],
            [$prog3->id, $stakeholders['bappeda']->id, 'governance', 'Keterlambatan sinkronisasi jadwal pencairan dana dukungan papan interpretasi.', 2, 4, 'Penjadwalan rapat koordinasi bulanan antara Bappeda, Dispar, dan DMO.', 1, 3, 'monitored'],
        ];
        if (Risk::count() === 0) {
            foreach ($risksData as [$pid, $oid, $cat, $desc, $l, $im, $mit, $rl, $ri, $st]) {
                Risk::create([
                    'program_id' => $pid,
                    'owner_id' => $oid,
                    'category' => $cat,
                    'description' => $desc,
                    'likelihood' => $l,
                    'impact' => $im,
                    'mitigation' => $mit,
                    'residual_likelihood' => $rl,
                    'residual_impact' => $ri,
                    'status' => $st,
                ]);
            }
        }

        // 10. Indicators (Modules 8, 9, 10, 11)
        $indicatorsData = [
            // KPI / Module 8
            ['KPI-OUT', 'Capaian Target Output Program', 'KPI', 'Output', '%', 85, 0.25],
            ['KPI-PAR', 'Tingkat Partisipasi Mitra Aktif', 'KPI', 'Partisipasi', '%', 85, 0.20],
            ['KPI-KOR', 'Efektivitas Koordinasi Antar-Stakeholder', 'KPI', 'Koordinasi', 'skor', 80, 0.20],
            ['KPI-TRU', 'Indeks Kepercayaan Antarmitra (Trust)', 'KPI', 'Kepercayaan', 'skor', 80, 0.20],
            ['KPI-EFE', 'Efektivitas Dampak Program Kemitraan', 'KPI', 'Efektivitas', 'skor', 80, 0.15],
            // TBL / Module 9
            ['TBL-PPL-1', 'Keterlibatan Tenaga Kerja & Komunitas Lokal', 'TBL', 'People', '%', 75, 0.20],
            ['TBL-PPL-2', 'Kepuasan & Pemerataan Manfaat Sosial Masyarakat', 'TBL', 'People', 'skor', 80, 0.15],
            ['TBL-PLN-1', 'Kepatuhan Konservasi & Daya Dukung Lingkungan', 'TBL', 'Planet', 'skor', 80, 0.20],
            ['TBL-PLN-2', 'Pengelolaan Sampah & Pengurangan Plastik Sekali Pakai', 'TBL', 'Planet', '%', 75, 0.15],
            ['TBL-PRF-1', 'Pertumbuhan Pendapatan Mitra Lokal', 'TBL', 'Profit', '%', 20, 0.15],
            ['TBL-PRF-2', 'Penyerapan Belanja Wisata di Ekosistem Lokal', 'TBL', 'Profit', '%', 70, 0.15],
            // CHSE & Shared Value / Module 11
            ['CHSE-C', 'Cleanliness (Kebersihan Fasilitas & Sanitasi)', 'CHSE', 'Cleanliness', 'skor', 85, 0.20],
            ['CHSE-H', 'Health (Kesehatan, Air Bersih & P3K)', 'CHSE', 'Health', 'skor', 85, 0.20],
            ['CHSE-S', 'Safety (Keselamatan Wisatawan & Mitigasi Bencana)', 'CHSE', 'Safety', 'skor', 85, 0.20],
            ['CHSE-E', 'Environment (Pengelolaan Limbah & Hemat Energi)', 'CHSE', 'Environment', 'skor', 80, 0.20],
            ['SV-LSC', 'Shared Value: Keterlibatan Rantai Pasok Lokal', 'CHSE', 'LocalSupply', '%', 65, 0.20],
        ];

        $indicators = [];
        foreach ($indicatorsData as [$code, $name, $group, $dim, $unit, $target, $weight]) {
            $indicators[$code] = Indicator::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'module_group' => $group,
                    'dimension' => $dim,
                    'unit' => $unit,
                    'target' => $target,
                    'weight' => $weight,
                    'active' => true,
                ]
            );
        }

        // 11. Assessments & Scores
        if (Assessment::count() === 0) {
            $ass1 = Assessment::create([
                'program_id' => $prog1->id,
                'stakeholder_id' => $stakeholders['pokdarwis_karang']->id,
                'assessor_id' => $users['dmo']->id,
                'assessment_type' => 'COMPREHENSIVE',
                'period' => '2026-Q3',
                'status' => 'verified',
                'summary_notes' => 'Kinerja paket ekowisata Karang Biru melampaui target partisipasi dengan skor konservasi sangat baik.',
            ]);
            $scores1 = [
                'KPI-OUT' => [82, 85], 'KPI-PAR' => [88, 88], 'KPI-KOR' => [84, 84], 'KPI-TRU' => [86, 86], 'KPI-EFE' => [83, 83],
                'TBL-PPL-1' => [84, 88], 'TBL-PPL-2' => [82, 82], 'TBL-PLN-1' => [87, 87], 'TBL-PLN-2' => [78, 80], 'TBL-PRF-1' => [24, 86], 'TBL-PRF-2' => [74, 84],
                'CHSE-C' => [84, 84], 'CHSE-H' => [81, 81], 'CHSE-S' => [88, 88], 'CHSE-E' => [83, 83], 'SV-LSC' => [70, 85],
            ];
            foreach ($scores1 as $code => [$obs, $norm]) {
                $ind = $indicators[$code];
                AssessmentScore::create([
                    'assessment_id' => $ass1->id,
                    'indicator_id' => $ind->id,
                    'observed_value' => $obs,
                    'normalized_score' => $norm,
                    'target_snapshot' => $ind->target,
                    'weight_snapshot' => $ind->weight,
                ]);
            }

            $ass2 = Assessment::create([
                'program_id' => $prog2->id,
                'stakeholder_id' => $stakeholders['hs_paguyuban']->id,
                'assessor_id' => $users['dmo']->id,
                'assessment_type' => 'CHSE',
                'period' => '2026-Q3',
                'status' => 'verified',
                'summary_notes' => 'Evaluasi internal CHSE dan rantai pasok lokal klaster homestay & UMKM.',
            ]);
            $scores2 = [
                'KPI-OUT' => [74, 76], 'KPI-PAR' => [78, 78], 'KPI-KOR' => [75, 75], 'KPI-TRU' => [79, 79], 'KPI-EFE' => [74, 74],
                'TBL-PPL-1' => [79, 82], 'TBL-PPL-2' => [75, 75], 'TBL-PLN-1' => [72, 72], 'TBL-PLN-2' => [68, 72], 'TBL-PRF-1' => [18, 75], 'TBL-PRF-2' => [66, 78],
                'CHSE-C' => [80, 80], 'CHSE-H' => [74, 74], 'CHSE-S' => [76, 76], 'CHSE-E' => [73, 73], 'SV-LSC' => [64, 79],
            ];
            foreach ($scores2 as $code => [$obs, $norm]) {
                $ind = $indicators[$code];
                AssessmentScore::create([
                    'assessment_id' => $ass2->id,
                    'indicator_id' => $ind->id,
                    'observed_value' => $obs,
                    'normalized_score' => $norm,
                    'target_snapshot' => $ind->target,
                    'weight_snapshot' => $ind->weight,
                ]);
            }

            $ass3 = Assessment::create([
                'program_id' => $prog3->id,
                'stakeholder_id' => $stakeholders['pokdarwis_mangrove']->id,
                'assessor_id' => $users['dmo']->id,
                'assessment_type' => 'TBL',
                'period' => '2026-Q3',
                'status' => 'verified',
                'summary_notes' => 'Program mangrove berdampak ekologis kuat namun memerlukan penguatan pembiayaan & pemasaran paket.',
            ]);
            $scores3 = [
                'KPI-OUT' => [64, 68], 'KPI-PAR' => [70, 70], 'KPI-KOR' => [68, 68], 'KPI-TRU' => [74, 74], 'KPI-EFE' => [67, 67],
                'TBL-PPL-1' => [72, 75], 'TBL-PPL-2' => [70, 70], 'TBL-PLN-1' => [84, 84], 'TBL-PLN-2' => [74, 76], 'TBL-PRF-1' => [12, 60], 'TBL-PRF-2' => [55, 65],
                'CHSE-C' => [70, 70], 'CHSE-H' => [68, 68], 'CHSE-S' => [72, 72], 'CHSE-E' => [82, 82], 'SV-LSC' => [52, 66],
            ];
            foreach ($scores3 as $code => [$obs, $norm]) {
                $ind = $indicators[$code];
                AssessmentScore::create([
                    'assessment_id' => $ass3->id,
                    'indicator_id' => $ind->id,
                    'observed_value' => $obs,
                    'normalized_score' => $norm,
                    'target_snapshot' => $ind->target,
                    'weight_snapshot' => $ind->weight,
                ]);
            }
        }

        // 12. Decisions & Action Items + DSS Evaluations (Module 12)
        if (Decision::count() === 0) {
            $dec1 = Decision::create([
                'program_id' => $prog1->id,
                'decided_by' => $users['dmo']->id,
                'readiness_score' => 84.80,
                'dss_wsm_score' => 85.75,
                'outcome' => Decision::OUTCOME_CONTINUE,
                'threshold_snapshot' => ['continue' => 75, 'fix' => 55],
                'dss_criteria_snapshot' => ['urgency' => 84, 'impact' => 90, 'feasibility' => 86, 'inclusivity' => 85, 'sustainability' => 88, 'resource_availability' => 78],
                'rationale' => 'Skor readiness 84.80 melampaui ambang 75. Program layak diperluas ke klaster homestay penyangga.',
                'date' => '2026-11-10',
            ]);
            ActionItem::create([
                'decision_id' => $dec1->id,
                'owner_id' => $stakeholders['op_ecomarine']->id,
                'description' => 'Ekspansi kapasitas 2 jadwal paket ekowisata per minggu dengan melibatkan homestay zona penyangga.',
                'due_at' => '2026-12-20',
                'status' => 'in_progress',
                'target' => 'Tambah 4 unit homestay mitra baru',
            ]);

            $dec2 = Decision::create([
                'program_id' => $prog2->id,
                'decided_by' => $users['pemda']->id,
                'readiness_score' => 72.40,
                'dss_wsm_score' => 78.20,
                'outcome' => Decision::OUTCOME_FIX,
                'threshold_snapshot' => ['continue' => 75, 'fix' => 55],
                'dss_criteria_snapshot' => ['urgency' => 82, 'impact' => 80, 'feasibility' => 78, 'inclusivity' => 84, 'sustainability' => 74, 'resource_availability' => 68],
                'rationale' => 'Readiness berada pada zona Perbaiki & Rencana Aksi (55–74.9) karena aspek Health & pemerataan homestay pinggiran perlu penguatan.',
                'date' => '2026-11-15',
            ]);
            ActionItem::create([
                'decision_id' => $dec2->id,
                'owner_id' => $stakeholders['hs_paguyuban']->id,
                'description' => 'Audit ulang sanitasi air bersih dan pelatihan standar CHSE bagi 8 homestay zona pinggiran.',
                'due_at' => '2026-12-28',
                'status' => 'pending',
                'target' => 'Skor Health CHSE naik minimal menjadi 82',
            ]);
        }

        if (DssEvaluation::count() === 0) {
            $weights = SystemSetting::getJson('dss_weights');
            $dssSamples = [
                [$p1->id, $prog1->id, 'Prioritas Ekspansi Paket Ekowisata Karang Biru', 84, 90, 86, 85, 88, 78, 'Kandidat utama perluasan kemitraan Q1 2027.'],
                [$p2->id, $prog2->id, 'Penguatan Rantai Pasok Kuliner & CHSE Homestay', 82, 80, 78, 84, 74, 68, 'Dampak inklusivitas tinggi bagi UMKM dan homestay warga.'],
                [$p3->id, $prog3->id, 'Akselerasi Konservasi & Eduwisata Mangrove Teluk Lestari', 76, 82, 70, 78, 92, 62, 'Skor keberlanjutan lingkungan tertinggi; butuh dukungan anggaran infrastruktur.'],
                [$p4->id, null, 'Usulan Rute Wisata Budaya Tenun Mina Jaya', 68, 74, 76, 80, 72, 65, 'Diversifikasi produk budaya di luar wisata bahari.'],
            ];
            foreach ($dssSamples as [$pid, $prid, $title, $u, $im, $f, $inc, $s, $res, $notes]) {
                $wsm = round(
                    $u * ($weights['urgency'] ?? 0.2) +
                    $im * ($weights['impact'] ?? 0.25) +
                    $f * ($weights['feasibility'] ?? 0.15) +
                    $inc * ($weights['inclusivity'] ?? 0.15) +
                    $s * ($weights['sustainability'] ?? 0.15) +
                    $res * ($weights['resource_availability'] ?? 0.10),
                    2
                );
                $label = $wsm >= 80 ? 'Prioritas Tinggi' : ($wsm >= 65 ? 'Prioritas Sedang' : 'Prioritas Rendah');
                DssEvaluation::create([
                    'partnership_id' => $pid,
                    'program_id' => $prid,
                    'evaluated_by' => $users['dmo']->id,
                    'title' => $title,
                    'urgency_score' => $u,
                    'impact_score' => $im,
                    'feasibility_score' => $f,
                    'inclusivity_score' => $inc,
                    'sustainability_score' => $s,
                    'resource_availability_score' => $res,
                    'weights_snapshot' => $weights,
                    'wsm_score' => $wsm,
                    'priority_label' => $label,
                    'notes' => $notes,
                ]);
            }
        }

        // 13. Communication, Meetings & Notifications (Module 5)
        if (Communication::count() === 0) {
            $comm1 = Communication::create([
                'user_id' => $users['dmo']->id,
                'program_id' => $prog1->id,
                'type' => 'announcement',
                'title' => 'Pengaturan Kuota Kunjungan Zona Karang Biru Periode Libur Akhir Tahun',
                'body' => 'Seluruh operator tur dan pokdarwis diharap mendaftarkan jadwal rombongan H-2 untuk menjaga daya dukung maksimal 80 wisatawan/hari di zona inti.',
                'pinned' => true,
            ]);
            CommunicationReply::create([
                'communication_id' => $comm1->id,
                'user_id' => $users['operator']->id,
                'body' => 'Siap, Eco-Marine Tour sudah menyesuaikan slot keberangkatan pagi dan siang sesuai kuota.',
            ]);

            $comm2 = Communication::create([
                'user_id' => $users['umkm']->id,
                'program_id' => $prog2->id,
                'type' => 'forum',
                'title' => 'Koordinasi Jadwal Pengiriman Paket Sarapan & Kemasan Ramah Lingkungan',
                'body' => 'Mohon konfirmasi jumlah kamar terisi dari rekan-rekan homestay setiap pukul 19.00 WIB agar produksi pagi dapat tepat waktu.',
                'pinned' => false,
            ]);
            CommunicationReply::create([
                'communication_id' => $comm2->id,
                'user_id' => $users['homestay']->id,
                'body' => 'Paguyuban Homestay siap mengirimkan rekap okupansi harian melalui grup koordinasi sebelum jam 19.00.',
            ]);
        }

        if (Meeting::count() === 0) {
            Meeting::create([
                'program_id' => $prog1->id,
                'organizer_id' => $users['dmo']->id,
                'title' => 'Rapat Evaluasi Triwulan III Jejaring Destinasi Pesisir Arunika',
                'agenda' => "1. Review realisasi anggaran dan distribusi manfaat.\n2. Pembahasan skor CHSE dan tindak lanjut homestay pinggiran.\n3. Penetapan kesiapan musim liburan.",
                'scheduled_at' => now()->subDays(12),
                'location' => 'Arunika Tourism Hub & Hybrid Zoom',
                'minutes' => 'Dihadiri 7 perwakilan stakeholder. Disepakati penguatan rotasi tamu ke homestay zona penyangga dan perbaikan sanitasi air di 8 unit homestay.',
                'decisions_summary' => 'Lanjutkan ekspansi paket Karang Biru; lakukan pendampingan CHSE pada klaster homestay sebelum 28 Desember 2026.',
                'status' => 'completed',
            ]);
            Meeting::create([
                'program_id' => $prog3->id,
                'organizer_id' => $users['pemda']->id,
                'title' => 'Rapat Koordinasi Sinkronisasi Anggaran Konservasi Mangrove 2027',
                'agenda' => "1. Evaluasi survival rate bibit mangrove.\n2. Jadwal pencairan hibah jalur interpretasi.\n3. Perluasan promosi paket eduwisata sekolah.",
                'scheduled_at' => now()->addDays(5),
                'location' => 'Ruang Rapat Dispar Kab. Pesisir Arunika',
                'status' => 'scheduled',
            ]);
        }

        if (InternalNotification::count() === 0) {
            InternalNotification::create([
                'user_id' => $users['dmo']->id,
                'title' => 'Proposal Baru Menunggu Verifikasi',
                'message' => 'Paguyuban Homestay Nyaman Arunika mengajukan proposal "Penguatan Standar CHSE & Pemasaran Digital".',
                'link' => '/partnerships',
            ]);
            InternalNotification::create([
                'user_id' => $users['pemda']->id,
                'title' => 'Persetujuan Kemitraan Diperlukan',
                'message' => 'Proposal "Integrasi Wisata Budaya Tenun Mina Jaya & Jelajah Pesisir" menunggu persetujuan Pemerintah Daerah.',
                'link' => '/partnerships',
            ]);
            InternalNotification::create([
                'user_id' => $users['homestay']->id,
                'title' => 'Tindak Lanjut Evaluasi CHSE',
                'message' => 'Terdapat Action Item perbaikan sanitasi air bersih & standar CHSE dengan tenggat 28 Desember 2026.',
                'link' => '/assessments',
            ]);
        }

        if (AuditLog::count() === 0) {
            AuditLog::record('system.seeded', 'System', null, ['destination' => 'Pesisir Arunika', 'roles_count' => 7], $users['user']->id);
            AuditLog::record('partnership.activated', 'Partnership', $p1->id, ['title' => $p1->title], $users['pemda']->id);
        }
    }
}
