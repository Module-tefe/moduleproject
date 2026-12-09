<?php

namespace Database\Seeders;

use App\Models\SentryApiContract;
use App\Models\SentryDivision;
use App\Models\SentryHistory;
use App\Models\SentryProject;
use App\Models\SentryProjectMembership;
use App\Models\SentrySprint;
use App\Models\SentryTask;
use App\Models\SentryUseCase;
use App\Models\SentryUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SentrySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $mentor = SentryUser::firstOrCreate(
            ['email' => 'damos@majastic.internal'],
            [
                'name' => null,
                'password' => Hash::make('Adrigodri123'),
                'avatar' => '🛡️',
                'is_active' => true,
            ]
        );

        if (SentryProject::count() > 0) {
            return;
        }

        $project = SentryProject::create([
            'name' => 'Corpo Majastic — Ekosistem Portal & Sub-Web',
            'slug' => 'corpo-majastic-ecosystem',
            'description' => 'Ekosistem multi-projek & multi-divisi: pusat menyediakan Master Data bersama & Use Case, sementara tiap divisi membangun Sub-Website dengan database operasional masing-masing serta saling terhubung via API Contract.',
            'status' => 'ACTIVE',
            'multi_division_mode' => true,
            'github_repo' => 'TefaMajastic/k11-starter-core',
            'protected_files' => [
                'bootstrap/app.php',
                'composer.json',
                'package.json',
                'vite.config.js',
                '.env.example',
                'routes/console.php',
            ],
            'obsidian_github_repo' => 'majastic/obsidian-vault-k11',
            'obsidian_branch' => 'main',
            'obsidian_root_path' => '',
            'master_tables' => [
                [
                    'id' => 'mt-1',
                    'table_name' => 'master_karyawan',
                    'owner' => 'Corpo Majastic (Read-Only)',
                    'access_mode' => 'Master API & Read-Only DB',
                    'endpoint' => 'GET /api/master/karyawan',
                    'columns' => ['id', 'nip', 'nama_lengkap', 'email_kantor', 'divisi_kode', 'status_aktif'],
                    'purpose' => 'Single Source of Truth identitas user agar terbaca konsisten di semua Sub-Website tanpa duplikasi tabel.',
                ],
                [
                    'id' => 'mt-2',
                    'table_name' => 'master_subweb_roles',
                    'owner' => 'Corpo Majastic (Read-Only)',
                    'access_mode' => 'Master Auth API',
                    'endpoint' => 'GET /api/master/auth/me?subweb={kode}',
                    'columns' => ['karyawan_id', 'subweb_code', 'role_name', 'permissions_json'],
                    'purpose' => 'Menentukan hak akses berbeda untuk karyawan yang sama di tiap Sub-Website.',
                ],
                [
                    'id' => 'mt-3',
                    'table_name' => 'master_unit_divisi',
                    'owner' => 'Corpo Majastic (Read-Only)',
                    'access_mode' => 'Master API',
                    'endpoint' => 'GET /api/master/divisi',
                    'columns' => ['id', 'kode_divisi', 'nama_divisi', 'subweb_url'],
                    'purpose' => 'Referensi kode unit resmi perusahaan untuk laporan, approval lintas divisi, dan estafet.',
                ],
            ],
            'available_dev_roles' => ['FULLSTACK', 'UI_FE', 'QA_SUPPORT'],
            'mentor_user_id' => $mentor->id,
        ]);

        SentryProjectMembership::create([
            'project_id' => $project->id,
            'user_id' => $mentor->id,
            'division_id' => null,
            'role' => 'MENTOR',
            'can_verify_division' => true,
            'is_active' => true,
        ]);

        $div1 = SentryDivision::create([
            'project_id' => $project->id,
            'code' => 'SUB-01',
            'name' => 'Divisi 1 — Identity & SDM',
            'subweb_name' => 'Portal SDM & Hak Akses Karyawan',
            'subweb_domain' => 'sdm.corpo-majastic.id',
            'database_name' => 'db_subweb_sdm',
            'api_prefix' => '/api/v1/sdm',
            'focus' => 'Sinkronisasi Master Karyawan, profil internal, dan API verifikasi peran Sub-Web',
            'repo_branch' => 'divisi-1-sdm',
            'extra_protected_files' => [],
            'allowed_files' => [],
        ]);

        $div2 = SentryDivision::create([
            'project_id' => $project->id,
            'code' => 'SUB-02',
            'name' => 'Divisi 2 — Katalog & Inventaris',
            'subweb_name' => 'Portal Katalog & Stok Aset',
            'subweb_domain' => 'aset.corpo-majastic.id',
            'database_name' => 'db_subweb_aset',
            'api_prefix' => '/api/v1/assets',
            'focus' => 'Manajemen aset kantor, stok gudang, & penyedia API cek ketersediaan barang',
            'repo_branch' => 'divisi-2-aset',
            'extra_protected_files' => [],
            'allowed_files' => [],
        ]);

        $div3 = SentryDivision::create([
            'project_id' => $project->id,
            'code' => 'SUB-03',
            'name' => 'Divisi 3 — Peminjaman & Layanan',
            'subweb_name' => 'Portal Pengajuan & Ticketing',
            'subweb_domain' => 'layanan.corpo-majastic.id',
            'database_name' => 'db_subweb_layanan',
            'api_prefix' => '/api/v1/loans',
            'focus' => 'Alur pengajuan pinjam aset & approval (mengonsumsi API SUB-01 & SUB-02)',
            'repo_branch' => 'divisi-3-layanan',
            'extra_protected_files' => [],
            'allowed_files' => [],
        ]);

        $devPass = Hash::make('majastic123');

        $hanan = SentryUser::firstOrCreate(['email' => 'hanan@majastic.tefa'], ['password' => $devPass, 'avatar' => '🛠️']);
        $fardan = SentryUser::firstOrCreate(['email' => 'fardan@majastic.tefa'], ['password' => $devPass, 'avatar' => '🎨']);
        $algifari = SentryUser::firstOrCreate(['email' => 'algifari@majastic.tefa'], ['password' => $devPass, 'avatar' => '💻']);
        $febian = SentryUser::firstOrCreate(['email' => 'febian@majastic.tefa'], ['password' => $devPass, 'avatar' => '🎨']);
        $nova = SentryUser::firstOrCreate(['email' => 'nova@majastic.tefa'], ['password' => $devPass, 'avatar' => '🧪']);
        $rizky = SentryUser::firstOrCreate(['email' => 'rizky@majastic.tefa'], ['password' => $devPass, 'avatar' => '🛠️']);

        SentryProjectMembership::insert([
            [
                'project_id' => $project->id,
                'user_id' => $hanan->id,
                'division_id' => $div1->id,
                'role' => 'FULLSTACK',
                'can_verify_division' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'project_id' => $project->id,
                'user_id' => $fardan->id,
                'division_id' => $div1->id,
                'role' => 'UI_FE',
                'can_verify_division' => false,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'project_id' => $project->id,
                'user_id' => $algifari->id,
                'division_id' => $div2->id,
                'role' => 'FULLSTACK',
                'can_verify_division' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'project_id' => $project->id,
                'user_id' => $febian->id,
                'division_id' => $div2->id,
                'role' => 'UI_FE',
                'can_verify_division' => false,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'project_id' => $project->id,
                'user_id' => $rizky->id,
                'division_id' => $div3->id,
                'role' => 'FULLSTACK',
                'can_verify_division' => false,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'project_id' => $project->id,
                'user_id' => $nova->id,
                'division_id' => $div3->id,
                'role' => 'QA_SUPPORT',
                'can_verify_division' => false,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $spr1 = SentrySprint::create([
            'project_id' => $project->id,
            'week_number' => 1,
            'title' => 'Sprint 1 — Koneksi Master Data & Kontrak API Awal',
            'mode' => 'ONLINE',
            'status' => 'COMPLETED',
            'date_label' => $now->copy()->startOfMonth()->format('d M Y'),
            'mentor_note' => 'Sprint Online: Setup DB lokal tiap Sub-Web, baca master_karyawan, dan kunci kontrak JSON pertama.',
        ]);

        $spr2 = SentrySprint::create([
            'project_id' => $project->id,
            'week_number' => 2,
            'title' => 'Sprint 2 — Implementasi Endpoint & Konsumsi Dummy UI',
            'mode' => 'ONLINE',
            'status' => 'ACTIVE',
            'date_label' => $now->copy()->startOfMonth()->addWeek()->format('d M Y'),
            'mentor_note' => 'Sprint Online (Aktif): Rilis API LIVE dan integrasi JSON MOCK_READY lintas divisi.',
        ]);

        SentrySprint::create([
            'project_id' => $project->id,
            'week_number' => 3,
            'title' => 'Sprint 3 — Integrasi Lintas Sub-Web & Review PR',
            'mode' => 'ONLINE',
            'status' => 'PLANNED',
            'date_label' => $now->copy()->startOfMonth()->addWeeks(2)->format('d M Y'),
            'mentor_note' => 'Sprint Online: Hit API asli antar divisi dan verifikasi diff PR.',
        ]);

        SentrySprint::create([
            'project_id' => $project->id,
            'week_number' => 4,
            'title' => 'Sprint 4 — Evaluasi Bulanan Offline & Estafet Obsidian',
            'mode' => 'OFFLINE_EVALUATION',
            'status' => 'PLANNED',
            'date_label' => $now->copy()->endOfMonth()->previous('Saturday')->format('d M Y'),
            'mentor_note' => 'Evaluasi Offline Akhir Bulan: Demo integrasi antar Sub-Web dan pencatatan estafet Vault Obsidian.',
        ]);

        $uc1 = SentryUseCase::create([
            'project_id' => $project->id,
            'division_id' => $div1->id,
            'code' => 'UC-SDM-01',
            'title' => 'Profil Karyawan & Resolusi Hak Akses Lintas Sub-Web',
            'business_goal' => 'Menyediakan identitas karyawan yang seragam dari Master Tabel Corpo Majastic sekaligus memetakan hak akses berbeda untuk setiap Sub-Website.',
            'figma_url' => 'https://www.figma.com/design/corpo-majastic-sub01',
            'obsidian_note' => '02_API-Contracts/SUB-01-Identity-SDM.md',
        ]);

        $uc2 = SentryUseCase::create([
            'project_id' => $project->id,
            'division_id' => $div2->id,
            'code' => 'UC-ASET-01',
            'title' => 'Katalog Aset, Filter Stok & Reservasi Ketersediaan',
            'business_goal' => 'Mengelola inventaris barang kantor di db_subweb_aset dan menyediakan endpoint cek stok real-time untuk dikonsumsi Sub-Web Peminjaman.',
            'figma_url' => 'https://www.figma.com/design/corpo-majastic-sub02',
            'obsidian_note' => '02_API-Contracts/SUB-02-Katalog-Aset.md',
        ]);

        $uc3 = SentryUseCase::create([
            'project_id' => $project->id,
            'division_id' => $div3->id,
            'code' => 'UC-LAYANAN-01',
            'title' => 'Pengajuan Peminjaman Aset & Approval Lintas Divisi',
            'business_goal' => 'Memproses pengajuan peminjaman oleh karyawan tanpa membuat ulang tabel user/aset—wajib memverifikasi hak akses ke SUB-01 dan stok ke SUB-02 via API.',
            'figma_url' => 'https://www.figma.com/design/corpo-majastic-sub03',
            'obsidian_note' => '02_API-Contracts/SUB-03-Peminjaman-Layanan.md',
        ]);

        $api1 = SentryApiContract::create([
            'project_id' => $project->id,
            'use_case_id' => $uc1->id,
            'provider_division_id' => $div1->id,
            'consumer_division_ids' => [$div2->id, $div3->id],
            'name' => 'Cek Identitas & Role Karyawan per Sub-Website',
            'method' => 'GET',
            'path' => '/api/v1/sdm/karyawan/{nip}/akses',
            'auth_type' => 'Bearer Token (Corpo SSO)',
            'status' => 'LIVE',
            'version' => 'v1.0',
            'request_example' => "{\n  \"headers\": {\n    \"Authorization\": \"Bearer <corpo_token>\",\n    \"X-Subweb-Code\": \"SUB-02\"\n  },\n  \"query\": {\n    \"subweb\": \"SUB-02\"\n  }\n}",
            'response_success_example' => "{\n  \"status\": \"ok\",\n  \"data\": {\n    \"karyawan_id\": 104,\n    \"nip\": \"EMP-2026-014\",\n    \"subweb\": \"SUB-02\",\n    \"role_di_subweb\": \"admin_gudang\"\n  }\n}",
            'response_error_example' => "{\n  \"status\": \"error\",\n  \"code\": \"ACCESS_DENIED\",\n  \"message\": \"Karyawan belum memiliki hak akses pada Sub-Website ini.\"\n}",
        ]);

        $api2 = SentryApiContract::create([
            'project_id' => $project->id,
            'use_case_id' => $uc2->id,
            'provider_division_id' => $div2->id,
            'consumer_division_ids' => [$div3->id],
            'name' => 'Daftar Katalog Aset & Filter Ketersediaan',
            'method' => 'GET',
            'path' => '/api/v1/assets/katalog',
            'auth_type' => 'Bearer Token (Corpo SSO)',
            'status' => 'MOCK_READY',
            'version' => 'v1.1',
            'request_example' => "{\n  \"query\": {\n    \"kategori\": \"elektronik\",\n    \"tersedia\": true\n  }\n}",
            'response_success_example' => "{\n  \"status\": \"ok\",\n  \"items\": [\n    {\n      \"asset_id\": \"AST-09\",\n      \"nama\": \"Proyektor Epson XGA\",\n      \"stok_tersedia\": 3\n    }\n  ]\n}",
            'response_error_example' => "{\n  \"status\": \"error\",\n  \"code\": \"INVALID_FILTER\"\n}",
            'breaking_note' => 'JSON Dummy terkunci — SUB-03 sudah boleh integrasi UI.',
        ]);

        $api3 = SentryApiContract::create([
            'project_id' => $project->id,
            'use_case_id' => $uc3->id,
            'provider_division_id' => $div3->id,
            'consumer_division_ids' => [$div1->id, $div2->id],
            'name' => 'Ajukan Peminjaman Aset Baru',
            'method' => 'POST',
            'path' => '/api/v1/loans/pengajuan',
            'auth_type' => 'Bearer Token (Corpo SSO)',
            'status' => 'DRAFT',
            'version' => 'v1.0',
            'request_example' => "{\n  \"borrower_karyawan_id\": 104,\n  \"asset_id\": \"AST-09\",\n  \"qty\": 1\n}",
            'response_success_example' => "{\n  \"status\": \"created\",\n  \"loan_code\": \"LN-2026-009\"\n}",
            'response_error_example' => "{\n  \"status\": \"error\",\n  \"code\": \"OUT_OF_STOCK\"\n}",
        ]);

        $t1 = SentryTask::create([
            'project_id' => $project->id,
            'division_id' => $div1->id,
            'use_case_id' => $uc1->id,
            'api_contract_id' => $api1->id,
            'sprint_id' => $spr1->id,
            'assignee_user_id' => $hanan->id,
            'title' => 'Endpoint Resolusi Karyawan & Hak Akses Sub-Web',
            'type' => 'ENDPOINT',
            'endpoint_method' => 'GET',
            'endpoint_route' => '/api/v1/sdm/karyawan/{nip}/akses',
            'role_hint' => 'FULLSTACK',
            'status' => 'DONE',
            'github_pr_url' => 'https://github.com/TefaMajastic/k11-starter-core/pull/11',
            'pr_number' => 11,
            'pr_summary' => 'Membaca master_karyawan & master_subweb_roles via read-only connection.',
            'division_verified_by_user_id' => $hanan->id,
            'division_verified_at' => $now->copy()->subDays(4),
            'integrity_check' => [
                'status' => 'PASSED',
                'violated_files' => [],
                'exempted_files' => [],
                'checked_at' => $now->copy()->subDays(4)->toIso8601String(),
                'message' => 'PR #11 lolos verifikasi integritas.',
            ],
            'last_updated_at' => $now->copy()->subDays(4),
        ]);

        SentryTask::create([
            'project_id' => $project->id,
            'division_id' => $div1->id,
            'use_case_id' => $uc1->id,
            'api_contract_id' => $api1->id,
            'sprint_id' => $spr2->id,
            'assignee_user_id' => $fardan->id,
            'title' => 'Slicing Matriks Hak Akses Karyawan per Sub-Web',
            'type' => 'UI_SLICING',
            'role_hint' => 'UI_FE',
            'status' => 'REVIEW',
            'github_pr_url' => 'https://github.com/TefaMajastic/k11-starter-core/pull/18',
            'pr_number' => 18,
            'pr_summary' => 'Slicing tampilan tabel peran lintas sub-web sesuai api-1.',
            'integrity_check' => [
                'status' => 'PASSED',
                'violated_files' => [],
                'exempted_files' => [],
                'checked_at' => $now->copy()->subHours(5)->toIso8601String(),
                'message' => 'PR #18 lolos verifikasi integritas.',
            ],
            'last_updated_at' => $now->copy()->subHours(5),
        ]);

        SentryTask::create([
            'project_id' => $project->id,
            'division_id' => $div2->id,
            'use_case_id' => $uc2->id,
            'api_contract_id' => $api2->id,
            'sprint_id' => $spr2->id,
            'assignee_user_id' => $algifari->id,
            'title' => 'Endpoint Katalog Aset & Filter Ketersediaan',
            'type' => 'ENDPOINT',
            'endpoint_method' => 'GET',
            'endpoint_route' => '/api/v1/assets/katalog',
            'role_hint' => 'FULLSTACK',
            'status' => 'REVIEW',
            'github_pr_url' => 'https://github.com/TefaMajastic/k11-starter-core/pull/19',
            'pr_number' => 19,
            'pr_summary' => 'Implementasi query filter aset di db_subweb_aset.',
            'integrity_check' => [
                'status' => 'WARNING',
                'violated_files' => ['package.json', 'vite.config.js'],
                'exempted_files' => [],
                'checked_at' => $now->copy()->subHours(4)->toIso8601String(),
                'message' => 'AI-Diff Alert: File fondasi (package.json, vite.config.js) ikut termodifikasi pada PR #19!',
            ],
            'last_updated_at' => $now->copy()->subHours(4),
        ]);

        SentryTask::create([
            'project_id' => $project->id,
            'division_id' => $div2->id,
            'use_case_id' => $uc2->id,
            'api_contract_id' => $api2->id,
            'sprint_id' => $spr2->id,
            'assignee_user_id' => $febian->id,
            'title' => 'Slicing Halaman Katalog & Empty State JSON Dummy',
            'type' => 'UI_SLICING',
            'role_hint' => 'UI_FE',
            'status' => 'IN_PROGRESS',
            'last_updated_at' => $now->copy()->subHours(3),
        ]);

        SentryTask::create([
            'project_id' => $project->id,
            'division_id' => $div3->id,
            'use_case_id' => $uc3->id,
            'api_contract_id' => $api3->id,
            'sprint_id' => $spr2->id,
            'assignee_user_id' => $rizky->id,
            'title' => 'Endpoint Ajukan Peminjaman & Konsumsi API SUB-01',
            'type' => 'ENDPOINT',
            'endpoint_method' => 'POST',
            'endpoint_route' => '/api/v1/loans/pengajuan',
            'role_hint' => 'FULLSTACK',
            'status' => 'BLOCKED',
            'blocker_note' => 'Menunggu kesepakatan payload OUT_OF_STOCK dari SUB-02.',
            'last_updated_at' => $now->copy()->subHours(10),
        ]);

        SentryTask::create([
            'project_id' => $project->id,
            'division_id' => $div3->id,
            'use_case_id' => $uc3->id,
            'api_contract_id' => $api2->id,
            'sprint_id' => $spr2->id,
            'assignee_user_id' => $nova->id,
            'title' => 'Uji Skenario JSON Dummy SUB-02 & Catatan Estafet',
            'type' => 'GENERAL',
            'role_hint' => 'QA_SUPPORT',
            'status' => 'TODO',
            'last_updated_at' => $now->copy()->subDay(),
        ]);

        SentryHistory::create([
            'project_id' => $project->id,
            'division_id' => $div1->id,
            'user_id' => $hanan->id,
            'task_id' => $t1->id,
            'sprint_id' => $spr1->id,
            'event_type' => 'TASK_APPROVED',
            'title' => 'API Resolusi Karyawan SUB-01 berstatus LIVE (PR #11)',
            'detail' => 'hanan menyelesaikan PR #11 untuk dikonsumsi SUB-02 & SUB-03.',
            'meta' => 'DONE',
        ]);
    }
}
