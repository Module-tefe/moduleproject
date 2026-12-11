<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ObsidianVaultService
{
    public const DEMO_REPO = 'majastic/obsidian-vault-k11';

    /**
     * Mengambil daftar file Markdown (.md) dari repo GitHub Vault Obsidian atau fallback terstandarisasi.
     */
    public function getVaultIndex(string $repo, string $branch = 'main', string $rootPath = '', bool $forceRefresh = false): array
    {
        $repo = GuardrailService::normalizeGithubRepo($repo) ?? trim($repo);
        if ($repo === '') {
            $defaultVault = (string) config('services.obsidian.repo', self::DEMO_REPO);
            $repo = GuardrailService::normalizeGithubRepo($defaultVault) ?? $defaultVault;
        }
        $branch = trim($branch) ?: (string) config('services.obsidian.branch', 'main');
        $rootPath = trim($rootPath, '/');

        if ($repo === '' || $repo === self::DEMO_REPO || app()->runningUnitTests()) {
            return [
                'source' => 'demo',
                'repo' => $repo ?: self::DEMO_REPO,
                'branch' => $branch,
                'error' => null,
                'files' => $this->demoFileList(),
            ];
        }

        $cacheKey = 'obsidian_vault_tree_' . md5("{$repo}|{$branch}|{$rootPath}");
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($repo, $branch, $rootPath) {
            $headers = [
                'Accept' => 'application/vnd.github.v3+json',
                'User-Agent' => 'Majastic-Sentry-Obsidian-Reader',
            ];
            if ($token = config('services.github.pat')) {
                $headers['Authorization'] = "Bearer {$token}";
            }

            try {
                $res = Http::withHeaders($headers)
                    ->timeout(8)
                    ->get("https://api.github.com/repos/{$repo}/git/trees/{$branch}", ['recursive' => 1]);

                if (! $res->successful()) {
                    return [
                        'source' => 'fallback',
                        'repo' => $repo,
                        'branch' => $branch,
                        'error' => "Tidak bisa membaca GitHub tree ({$repo}@{$branch}, HTTP {$res->status()}). Menampilkan Vault Standar Bawaan sementara.",
                        'files' => $this->demoFileList(),
                    ];
                }

                $tree = $res->json('tree') ?? [];
                $files = [];
                foreach ($tree as $item) {
                    if (($item['type'] ?? '') !== 'blob') {
                        continue;
                    }
                    $path = $item['path'] ?? '';
                    if (! str_ends_with(strtolower($path), '.md')) {
                        continue;
                    }
                    if ($rootPath !== '' && ! str_starts_with($path, $rootPath . '/')) {
                        continue;
                    }

                    $relative = $rootPath !== '' ? substr($path, strlen($rootPath) + 1) : $path;
                    $parts = explode('/', $relative);
                    $folder = count($parts) > 1 ? implode('/', array_slice($parts, 0, -1)) : 'Root';
                    $filename = end($parts);
                    $title = str_replace(['-', '_'], ' ', preg_replace('/\.md$/i', '', $filename));

                    $files[] = [
                        'path' => $path,
                        'relative' => $relative,
                        'folder' => $folder,
                        'filename' => $filename,
                        'title' => $title,
                    ];
                }

                usort($files, fn ($a, $b) => strcmp($a['relative'], $b['relative']));

                if (count($files) === 0) {
                    return [
                        'source' => 'fallback',
                        'repo' => $repo,
                        'branch' => $branch,
                        'error' => "Repository {$repo} tidak memiliki file .md di path tersebut. Menampilkan Vault Standar Bawaan.",
                        'files' => $this->demoFileList(),
                    ];
                }

                return [
                    'source' => 'github',
                    'repo' => $repo,
                    'branch' => $branch,
                    'error' => null,
                    'files' => $files,
                ];
            } catch (\Throwable $e) {
                return [
                    'source' => 'fallback',
                    'repo' => $repo,
                    'branch' => $branch,
                    'error' => 'Koneksi GitHub gagal: ' . $e->getMessage() . '. Menampilkan Vault Standar Bawaan.',
                    'files' => $this->demoFileList(),
                ];
            }
        });
    }

    public function getNoteContent(string $repo, string $branch, string $path, string $source = 'demo', bool $forceRefresh = false): string
    {
        if ($source !== 'github') {
            $demos = $this->demoContents();

            return $demos[$path] ?? $demos['00_Start-Here/00-Selamat-Datang.md'];
        }

        $cacheKey = 'obsidian_vault_note_' . md5("{$repo}|{$branch}|{$path}");
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($repo, $branch, $path) {
            $headers = ['User-Agent' => 'Majastic-Sentry-Obsidian-Reader'];
            if ($token = config('services.github.pat')) {
                $headers['Authorization'] = "Bearer {$token}";
            }

            $encodedPath = implode('/', array_map('rawurlencode', explode('/', $path)));
            $res = Http::withHeaders($headers)
                ->timeout(8)
                ->get("https://raw.githubusercontent.com/{$repo}/{$branch}/{$encodedPath}");

            if ($res->successful()) {
                return $res->body();
            }

            return "# Catatan Tidak Ditemukan\n\nGagal memuat file `{$path}` dari GitHub (HTTP {$res->status()}).";
        });
    }

    /**
     * Parsing aman YAML Frontmatter + Obsidian Callouts + [[Wikilinks]] + Markdown dasar.
     */
    public function parseAndRender(string $markdown, array $allFiles, string $baseRouteUrl): array
    {
        $frontmatter = [];
        $body = $markdown;

        // Extract YAML frontmatter --- ... ---
        if (preg_match('/^\s*---\r?\n(.*?)\r?\n---\r?\n(.*)$/s', $markdown, $matches)) {
            $yamlLines = preg_split('/\r?\n/', $matches[1]);
            foreach ($yamlLines as $line) {
                if (preg_match('/^([a-zA-Z0-9_-]+)\s*:\s*(.+)$/', trim($line), $kv)) {
                    $frontmatter[$kv[1]] = trim($kv[2], " \"'[]");
                }
            }
            $body = $matches[2];
        }

        // Map filename / title / path ke link ?note=
        $wikiLookup = [];
        foreach ($allFiles as $f) {
            $slugName = preg_replace('/\.md$/i', '', $f['filename']);
            $wikiLookup[strtolower($slugName)] = $f['path'];
            $wikiLookup[strtolower($f['path'])] = $f['path'];
            $wikiLookup[strtolower(preg_replace('/\.md$/i', '', $f['relative']))] = $f['path'];
        }

        $lines = preg_split('/\r?\n/', $body);
        $htmlParts = [];
        $inCodeBlock = false;
        $codeLang = '';
        $codeLines = [];
        $inList = false;
        $inCallout = false;
        $calloutType = 'info';
        $calloutTitle = '';
        $calloutBody = [];

        $flushList = function () use (&$inList, &$htmlParts) {
            if ($inList) {
                $htmlParts[] = '</ul>';
                $inList = false;
            }
        };

        $flushCallout = function () use (&$inCallout, &$calloutType, &$calloutTitle, &$calloutBody, &$htmlParts, $wikiLookup, $baseRouteUrl) {
            if ($inCallout) {
                $colors = match (strtolower($calloutType)) {
                    'warning', 'caution' => 'bg-amber-50 border-amber-300 text-amber-900',
                    'danger', 'error', 'bug' => 'bg-rose-50 border-rose-300 text-rose-900',
                    'tip', 'success', 'check' => 'bg-emerald-50 border-emerald-300 text-emerald-900',
                    default => 'bg-sky-50 border-sky-300 text-sky-900',
                };
                $innerHtml = implode('<br>', array_map(fn ($l) => $this->renderInline($l, $wikiLookup, $baseRouteUrl), $calloutBody));
                $titleSafe = e($calloutTitle ?: strtoupper($calloutType));
                $htmlParts[] = "<div class=\"rounded-xl border {$colors} p-4 my-4\"><div class=\"font-bold text-xs uppercase tracking-wider mb-1\">{$titleSafe}</div><div class=\"text-sm leading-relaxed\">{$innerHtml}</div></div>";
                $inCallout = false;
                $calloutBody = [];
            }
        };

        foreach ($lines as $line) {
            // Fenced code blocks ```
            if (preg_match('/^```([a-zA-Z0-9_-]*)\s*$/', $line, $m)) {
                $flushList();
                $flushCallout();
                if (! $inCodeBlock) {
                    $inCodeBlock = true;
                    $codeLang = $m[1] ?: 'text';
                    $codeLines = [];
                } else {
                    $codeEscaped = e(implode("\n", $codeLines));
                    $langLabel = e($codeLang);
                    $htmlParts[] = "<div class=\"my-4 rounded-xl overflow-hidden border border-slate-800 bg-slate-950\"><div class=\"flex items-center justify-between px-3 py-1.5 bg-slate-900 text-[11px] font-mono text-slate-400 border-b border-slate-800\"><span>{$langLabel}</span></div><pre class=\"p-3.5 overflow-x-auto text-xs font-mono text-slate-100 leading-relaxed\"><code>{$codeEscaped}</code></pre></div>";
                    $inCodeBlock = false;
                }
                continue;
            }

            if ($inCodeBlock) {
                $codeLines[] = $line;
                continue;
            }

            // Obsidian Callouts > [!type] Title
            if (preg_match('/^>\s*\[!([a-zA-Z0-9_-]+)\]\s*(.*)$/', $line, $cm)) {
                $flushList();
                $flushCallout();
                $inCallout = true;
                $calloutType = $cm[1];
                $calloutTitle = trim($cm[2]) ?: ucfirst($cm[1]);
                continue;
            }

            if ($inCallout) {
                if (str_starts_with($line, '>')) {
                    $calloutBody[] = ltrim(substr($line, 1));
                    continue;
                }
                $flushCallout();
            }

            $trimmed = trim($line);
            if ($trimmed === '') {
                $flushList();
                continue;
            }

            if ($trimmed === '---' || $trimmed === '***') {
                $flushList();
                $htmlParts[] = '<hr class="my-5 border-slate-200">';
                continue;
            }

            // Headings
            if (preg_match('/^(#{1,4})\s+(.+)$/', $line, $hm)) {
                $flushList();
                $lvl = strlen($hm[1]);
                $cls = match ($lvl) {
                    1 => 'text-xl font-bold text-slate-900 mt-2 mb-3 pb-2 border-b border-slate-200',
                    2 => 'text-base font-bold text-slate-900 mt-6 mb-2',
                    3 => 'text-sm font-bold text-slate-800 mt-4 mb-1.5',
                    default => 'text-xs font-bold uppercase tracking-wider text-slate-600 mt-3 mb-1',
                };
                $htmlParts[] = "<h{$lvl} class=\"{$cls}\">" . $this->renderInline($hm[2], $wikiLookup, $baseRouteUrl) . "</h{$lvl}>";
                continue;
            }

            // Lists (- / * / checkboxes)
            if (preg_match('/^[-*]\s+(\[[ xX]\]\s+)?(.+)$/', $trimmed, $lm)) {
                if (! $inList) {
                    $htmlParts[] = '<ul class="list-disc pl-5 my-2.5 space-y-1.5 text-sm text-slate-700">';
                    $inList = true;
                }
                $checkboxHtml = '';
                if (! empty($lm[1])) {
                    $checked = str_contains(strtolower($lm[1]), 'x');
                    $checkboxHtml = $checked
                        ? '<span class="inline-block mr-1.5 text-emerald-600 font-bold">☑</span>'
                        : '<span class="inline-block mr-1.5 text-slate-400">☐</span>';
                }
                $htmlParts[] = '<li>' . $checkboxHtml . $this->renderInline($lm[2], $wikiLookup, $baseRouteUrl) . '</li>';
                continue;
            }

            // Plain blockquote
            if (str_starts_with($trimmed, '>')) {
                $flushList();
                $quoteContent = $this->renderInline(ltrim(substr($trimmed, 1)), $wikiLookup, $baseRouteUrl);
                $htmlParts[] = "<blockquote class=\"border-l-4 border-slate-300 pl-3 py-1 my-3 text-sm text-slate-600 italic bg-slate-50 rounded-r-lg\">{$quoteContent}</blockquote>";
                continue;
            }

            $flushList();
            $htmlParts[] = '<p class="text-sm text-slate-700 leading-relaxed my-2.5">' . $this->renderInline($trimmed, $wikiLookup, $baseRouteUrl) . '</p>';
        }

        $flushList();
        $flushCallout();

        return [
            'frontmatter' => $frontmatter,
            'html' => implode("\n", $htmlParts),
        ];
    }

    protected function renderInline(string $text, array $wikiLookup, string $baseRouteUrl): string
    {
        $escaped = e($text);

        // Obsidian [[Target|Alias]] atau [[Target]]
        $escaped = preg_replace_callback('/\[\[([^\]]+)\]\]/', function ($m) use ($wikiLookup, $baseRouteUrl) {
            $raw = html_entity_decode($m[1], ENT_QUOTES);
            $parts = explode('|', $raw, 2);
            $target = trim($parts[0]);
            $label = trim($parts[1] ?? $target);

            $lookupKey = strtolower(preg_replace('/\.md$/i', '', $target));
            $matchedPath = $wikiLookup[$lookupKey] ?? null;

            if ($matchedPath) {
                $url = e($baseRouteUrl . '?note=' . urlencode($matchedPath));

                return "<a href=\"{$url}\" class=\"inline-flex items-center gap-1 font-medium text-purple-700 bg-purple-50 hover:bg-purple-100 border border-purple-200 px-1.5 py-0.5 rounded text-xs no-underline transition-colors\">[[{$label}]]</a>";
            }

            return "<span class=\"text-purple-600 font-medium text-xs bg-purple-50/50 px-1 rounded\">[[" . e($label) . ']]</span>';
        }, $escaped);

        // Markdown links [Label](https://...)
        $escaped = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', function ($m) {
            return "<a href=\"{$m[2]}\" target=\"_blank\" rel=\"noopener\" class=\"text-sky-600 hover:underline font-medium\">{$m[1]} ↗</a>";
        }, $escaped);

        // Inline code `...`
        $escaped = preg_replace('/`([^`]+)`/', '<code class="font-mono text-xs bg-slate-100 text-slate-800 border border-slate-200 px-1.5 py-0.5 rounded">$1</code>', $escaped);

        // Bold **...**
        $escaped = preg_replace('/\*\*([^*]+)\*\*/', '<strong class="font-semibold text-slate-900">$1</strong>', $escaped);

        // Italic *...*
        $escaped = preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $escaped);

        return $escaped;
    }

    protected function demoFileList(): array
    {
        $paths = array_keys($this->demoContents());
        $files = [];
        foreach ($paths as $path) {
            $parts = explode('/', $path);
            $folder = count($parts) > 1 ? implode('/', array_slice($parts, 0, -1)) : 'Root';
            $filename = end($parts);
            $title = str_replace(['-', '_'], ' ', preg_replace('/\.md$/i', '', $filename));
            $files[] = [
                'path' => $path,
                'relative' => $path,
                'folder' => $folder,
                'filename' => $filename,
                'title' => $title,
            ];
        }

        return $files;
    }

    protected function demoContents(): array
    {
        return [
            '00_Start-Here/00-Selamat-Datang.md' => <<<'MD'
---
type: handbook
scope: Satu Vault untuk Semua Projek
audience: K10, K11, K12, Guru (.smk) & Mentor (.internal)
tags: onboarding, bisnis-proses, coding-standard
---
# Buku Panduan Utama Tim Developer Majastic

> [!info] Arsitektur Vault: Satu untuk Semua
> Vault ini berfungsi sebagai **Single Source of Truth** untuk seluruh proyek di ekosistem Majastic. Detail teknis endpoint atau use case spesifik berada langsung di tab **Master Data & API Contract**, sementara Vault ini menjaga **aturan proses bisnis, SOP GitHub/PR, standar koding Laravel, dan mekanisme estafet tim**.

## Peta Bacaan Wajib
1. Pahami ritme sprint mingguan dan review PR berjenjang di [[01-Aturan-Sprint-dan-PR]].
2. Pelajari alur kerja proses bisnis tim dari analisis sampai rilis di [[01-Alur-Proses-Bisnis-Umum]].
3. Pelajari struktur proyek Laravel & aturan arsitektur bersama di [[01-Peta-Sistem-Laravel]].
4. Ikuti disiplin branch GitHub organisasi di [[01-Aturan-GitHub-Branch-dan-Commit]] serta rambu Guardrail AI di [[02-Aturan-Laravel-dan-Guardrail-AI]].
5. Gunakan format baku serah terima bulanan pada [[01-Template-Log-Estafet-Bulanan]].
MD,
            '00_Start-Here/01-Aturan-Sprint-dan-PR.md' => <<<'MD'
---
type: sop
sprint: Weekly Online + Monthly Offline Evaluation
status: enforced
---
# Aturan Main Sprint, Review Berjenjang & Pull Request

> [!warning] Ritme Sprint Bulanan & Estafet
> Dalam 1 bulan terdapat **4 Sprint mingguan**: minimal **2 Sprint Online** dan maksimal **1 Sprint Offline di akhir bulan** khusus untuk **Evaluasi Bulanan & Pencatatan Estafet Progres**.

## Alur Review PR Berjenjang (Anti AI-Zombie)
1. Setiap proyek terhubung ke **1 repositori resmi organisasi GitHub** yang didaftarkan oleh Mentor (`.internal` / `.smk`).
2. Developer mengambil task dari Papan Tugas, bekerja di branch divisinya (`feature/...` atau branch divisi), lalu menyetor **nomor/URL PR resmi proyek**.
3. Sistem **Auto-Guardrail** memindai daftar file yang berubah pada PR GitHub secara otomatis ([[02-Aturan-Laravel-dan-Guardrail-AI]]).
4. **Verifikator Divisi (K12 / Fullstack)** melakukan review awal, lalu **Mentor / Guru** menyetujui ke `DONE`.
MD,
            '01_Proses-Bisnis/01-Alur-Proses-Bisnis-Umum.md' => <<<'MD'
---
type: business-process
tags: workflow, tefa, sop
---
# Alur Proses Bisnis Umum Eksekusi Proyek

> [!tip] Fokus Belajar Berbasis Proyek Nyata
> Semua angkatan bekerja dalam pola perusahaan pengembangan perangkat lunak: kebutuhan bisnis dipecah per domain, disinkronkan kontrak datanya, lalu dieksekusi bertahap.

## Tahapan Siklus Kerja Tim
1. **Penentuan Masalah & Domain Bisnis**: Mentor menetapkan deskripsi proyek, Master Data bersama, dan pembagian tim/divisi.
2. **Pemetaan Use Case & Kontrak Data**: Daftar kebutuhan dan skema API antar tim dicatat di tab Use Case (tidak memenuhi isi Vault).
3. **Eksekusi Sprint Mingguan**: Developer memindahkan kartu `TODO` → `IN_PROGRESS` sambil melapor ke blocker jika terhambat lebih dari 48 jam.
4. **Quality Gate & PR Review**: Setiap kode wajib melewati Pull Request resmi dan lolos pemeriksaan Auto-Guardrail.
5. **Evaluasi Offline Akhir Bulan**: Demo berjalan, review histori sprint, serta pencatatan posisi estafet untuk dilanjutkan sprint/angkatan berikutnya.
MD,
            '01_Proses-Bisnis/02-Pembagian-Peran-Lintas-Angkatan.md' => <<<'MD'
---
type: governance
audience: Semua Role (.smk, .internal, .tefa)
---
# Pembagian Peran Lintas Angkatan & Sekolah

- **Guru / Lead Mentor (`.smk` & `.internal`)**: Pemegang otoritas penuh repositori resmi proyek, pembuka sprint, pengelola aturan Guardrail, dan pemberi approval akhir (`DONE`).
- **Mentor Divisi (Kelas 12 / Senior)**: Pendamping teknis harian di kelompok, membantu debugging, dan memverifikasi kelayakan PR tahap divisi.
- **Core Developer (Kelas 11 — `FULLSTACK` / `UI_FE`)**: Pengembang fitur utama backend, migrasi database, integrasi API, dan antarmuka Blade/Tailwind.
- **Junior Apprentice (Kelas 10 — `QA_SUPPORT`)**: Pembuatan komponen UI dasar, uji skenario endpoint, pengecekan responsivitas, serta dokumentasi.
MD,
            '02_Standar-Coding-Git/01-Aturan-GitHub-Branch-dan-Commit.md' => <<<'MD'
---
type: coding-standard
vcs: GitHub Organization
---
# Aturan Repositori Resmi GitHub, Branching & Commit

> [!danger] Dilarang Push Langsung ke Branch Main
> Seluruh pekerjaan wajib masuk lewat **Pull Request** pada **1 repositori resmi proyek** di organisasi GitHub sekolah/komunitas. PR dari repo pribadi di luar projek akan ditolak oleh Sentry.

## Standar Penamaan Branch & Commit
- **Branch kerja**: gunakan format `divisi-<kode>-<fitur>` atau `feat/<nama-fitur-singkat>` (misal: `feat/validasi-login-sso`).
- **Conventional Commits**: awali pesan commit dengan `feat:`, `fix:`, `refactor:`, `style:`, atau `docs:` agar histori proyek mudah dibaca saat evaluasi bulanan.
- **Ukuran PR**: usahakan 1 task Papan = 1 PR kecil yang fokus agar mudah di-review.
MD,
            '02_Standar-Coding-Git/01-Peta-Sistem-Laravel.md' => <<<'MD'
---
type: coding-standard
stack: Laravel Architecture
tags: laravel, mvc, coding-convention
---
# Standar Struktur Kode & Konvensi Laravel Tim

> [!info] Prinsip Kode Rapi & Mudah Dilanjutkan (Handover Ready)
> Kode bukan hanya untuk berjalan hari ini, melainkan harus mudah dibaca oleh rekan satu tim maupun adik kelas yang melanjutkan sprint berikutnya.

## Aturan Penulisan Kode di Proyek Laravel
1. **Controller Tipis (`app/Http/Controllers`)**: Fokus hanya pada validasi input, memanggil Service/Model, dan mengembalikan response/view.
2. **Logika Bisnis di Service (`app/Services`)**: Query kompleks, integrasi API eksternal, dan perhitungan aturan bisnis diletakkan terpisah di class Service agar bisa dipakai ulang tanpa duplikasi.
3. **Konfigurasi via `config/` (`config/services.php`)**: Jangan memanggil helper `env()` langsung di controller/service; selalu lewat `config(...)` agar aman saat deployment serverless (`config:cache`).
4. **Blade & Validasi CSRF**: Setiap `<form>` mutasi data wajib memakai `@csrf`, hindari logika query database berat langsung di file `.blade.php`, dan jaga responsivitas tampilan mobile.
MD,
            '02_Standar-Coding-Git/02-Aturan-Laravel-dan-Guardrail-AI.md' => <<<'MD'
---
type: guardrail
status: enforced
tags: auto-guardrail, github-pr, ai-safety
---
# Aturan Guardrail PR & Penggunaan AI Coding Assistant

> [!warning] Wajib Review Setiap Diff Hasil AI
> Siswa boleh memakai asisten AI untuk mempercepat belajar dan coding, namun bertanggung jawab penuh memahami baris kode yang disetor ke PR.

## Kebijakan Pemeriksaan Auto-Guardrail
- **Status `FAILED` (Diblokir)**: PR menyentuh `.env`, `.env.*` (kecuali `.env.example`), `vendor/`, atau `node_modules/`. Wajib dibersihkan sebelum bisa masuk kolom `REVIEW`.
- **Status `WARNING` (`AI-Diff Alert`)**: PR memodifikasi file fondasi arsitektur seperti `bootstrap/app.php`, `composer.json`, `package.json`, `vite.config.js`, `.env.example`, atau `routes/console.php` tanpa izin khusus.
- **Status `PASSED`**: PR bersih, hanya mengubah file fitur dalam cakupan tugas.
MD,
            '03_Estafet-Progres/01-Template-Log-Estafet-Bulanan.md' => <<<'MD'
---
type: template
usage: Evaluasi Offline Akhir Bulan
---
# Template Catatan Estafet Bulanan Tim

Gunakan poin di bawah ini saat Sprint Offline Akhir Bulan sebagai bahan serah terima tim:
- **Periode Sprint**: Minggu ke-1 s/d Minggu ke-4
- **Target Bisnis yang Tercapai**: Fitur inti yang sudah lolos ke status `DONE`
- **Hambatan & Utang Teknis (*Tech Debt*)**: Bug terbuka, endpoint yang masih dummy, atau konfigurasi environment yang perlu dilanjutkan bulan depan.
- **Rekomendasi Materi Penguatan**: Topik di Portal Belajar yang perlu diulang bersama di pertemuan berikutnya.
MD,
        ];
    }
}
