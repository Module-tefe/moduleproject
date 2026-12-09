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
        $repo = trim($repo);
        $branch = trim($branch) ?: 'main';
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
            if ($token = env('GITHUB_PAT')) {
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
            if ($token = env('GITHUB_PAT')) {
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
audience: Ekosistem Lintas Angkatan (K10, K11, K12)
sprint: Siklus Bulanan & Estafet
tags: onboarding, corpo-majastic, api-contract
---
# Selamat Datang di Ekosistem Corpo Majastic

> [!info] Ringkasan Ruang Kerja
> Majastic Sentry mensimulasikan **1 perusahaan induk (Corpo Majastic)** yang membangun ekosistem Sub-Website antar divisi. Pusat menyediakan **Master Data** bersama, sedangkan tiap divisi membangun Sub-Website dengan database operasional sendiri serta saling terhubung via **API Contract**.

## Cara Membaca Vault Ini
1. Pahami arsitektur Holding & Master Tabel di [[01-Peta-Sistem-Laravel]] sebelum menulis migrasi atau endpoint.
2. Pelajari aturan review berjenjang (K12 → Lead Mentor) & Auto-Guardrail di [[01-Aturan-Sprint-dan-PR]].
3. Sebelum integrasi lintas Sub-Web, cek kontrak JSON di [[SUB-01-Identity-SDM]], [[SUB-02-Katalog-Aset]], dan [[SUB-03-Peminjaman-Layanan]].
4. Catat posisi progres agar bisa diestafet ke bulan/angkatan berikutnya di [[01-Catatan-Estafet-Divisi]].

## Struktur Peran Lintas Angkatan
- **Mentor Divisi (`DIV_MENTOR` — Kelas 12)**: Pendamping harian 1 divisi, *First-Pass PR Review*, & penjaga estafet Obsidian.
- **Fullstack Core (`FULLSTACK` — Kelas 11)**: Pengelola DB operasional Sub-Web, konsumsi Master Data, & penerbit API Contract.
- **UI / Frontend (`UI_FE` — Kelas 11/10)**: Slicing Blade & integrasi memakai JSON `MOCK_READY` maupun API `LIVE`.
- **Junior Apprentice (`JUNIOR_QA` — Kelas 10)**: Slicing komponen UI, uji payload Postman, & dokumentasi estafet.
MD,
            '00_Start-Here/01-Aturan-Sprint-dan-PR.md' => <<<'MD'
---
type: sop
sprint: Weekly & Monthly Handoff
status: active
---
# Aturan Main Sprint, Review K12 & Pull Request

> [!warning] Ritme Sprint Bulanan & Estafet
> Dalam 1 bulan terdapat **4 Sprint mingguan**: minimal **2 Sprint Online** dan maksimal **1 Sprint Offline di akhir bulan** khusus untuk **Evaluasi Bulanan & Pencatatan Estafet Vault**.

## Alur Review PR Berjenjang (Anti AI-Zombie)
1. Siswa bekerja di branch divisinya (`divisi-1-sdm`, `divisi-2-aset`, `divisi-3-layanan`).
2. Saat **Setor PR**, siswa wajib mengisi ringkasan singkat: *file/route apa yang diubah dan skenario apa yang sudah dites*.
3. Sistem **Auto-Guardrail** otomatis mengecek apakah PR menyentuh file terlarang (`.env`, `vendor/`) atau file fondasi di [[02-Master-Data-dan-Guardrail]].
4. **Kelas 12 (`DIV_MENTOR`)** melakukan *First-Pass Verification*, lalu **Lead Mentor** menyetujui ke `DONE`.
MD,
            '01_Arsitektur-Corpo/01-Peta-Sistem-Laravel.md' => <<<'MD'
---
type: architecture
stack: Laravel, Shared Master Data, Cross-SubWeb API
tags: corpo-majastic, master-data, architecture
---
# Peta Ekosistem Corpo Majastic & Master Data

> [!tip] Prinsip Utama: Master Data Sama, Database Operasional Berbeda
> Corpo Majastic menyediakan **Master Tabel** (`master_karyawan`, `master_subweb_roles`, `master_unit_divisi`) secara **Read-Only**. Setiap Sub-Web hanya menyimpan `karyawan_id` / `nip` sebagai referensi tanpa membuat ulang tabel user.

## Peta 3 Sub-Website & Database Masing-Masing
- **SUB-01 (`sdm.corpo-majastic.id`)** → `db_subweb_sdm` • API Prefix `/api/v1/sdm`
- **SUB-02 (`aset.corpo-majastic.id`)** → `db_subweb_aset` • API Prefix `/api/v1/assets`
- **SUB-03 (`layanan.corpo-majastic.id`)** → `db_subweb_layanan` • API Prefix `/api/v1/loans`

Baca juga aturan proteksi file fondasi pada [[02-Master-Data-dan-Guardrail]].
MD,
            '01_Arsitektur-Corpo/02-Master-Data-dan-Guardrail.md' => <<<'MD'
---
type: guardrail
status: enforced
tags: master-schema, auto-guardrail, github-pr
---
# Aturan Proteksi Master Data & Auto-Guardrail PR

> [!danger] Dilarang Mengubah Skema Master atau Environment Secara Sepihak
> Saat menggunakan AI coding assistant, **Auto-Guardrail** di Papan Tugas akan memindai PR secara otomatis:

- **Blokir Mutlak (`FAILED`)**: `.env`, `.env.*` (selain `.example`), `vendor/`, `node_modules/`.
- **Peringatan (`WARNING`)**: Perubahan tidak disengaja pada `bootstrap/app.php`, `composer.json`, `package.json`, `vite.config.js`, `.env.example`, `routes/console.php`.
MD,
            '02_API-Contracts/SUB-01-Identity-SDM.md' => <<<'MD'
---
subweb: SUB-01
provider: Divisi 1 — Identity & SDM
status: LIVE & MOCK_READY
---
# API Contract SUB-01: Identity & Hak Akses Karyawan

## Target Bisnis
Memastikan karyawan dari `master_karyawan` terbaca seragam di semua Sub-Web namun memiliki hak akses spesifik per Sub-Web.

## Kontrak Utama (`LIVE`)
```json
GET /api/v1/sdm/karyawan/{nip}/akses?subweb=SUB-02
{
  "status": "ok",
  "data": {
    "karyawan_id": 104,
    "subweb": "SUB-02",
    "role_di_subweb": "admin_gudang"
  }
}
```
MD,
            '02_API-Contracts/SUB-02-Katalog-Aset.md' => <<<'MD'
---
subweb: SUB-02
provider: Divisi 2 — Katalog & Inventaris
status: MOCK_READY
---
# API Contract SUB-02: Katalog & Reservasi Stok Aset

## Target Bisnis
Mengelola barang di `db_subweb_aset` dan melayani permintaan cek & reservasi stok dari `SUB-03`.

- `GET /api/v1/assets/katalog` → Status **`MOCK_READY`** (JSON Dummy siap dipakai UI/FE & K10)
- `POST /api/v1/assets/{assetId}/reserve` → Status **`DRAFT`**
MD,
            '02_API-Contracts/SUB-03-Peminjaman-Layanan.md' => <<<'MD'
---
subweb: SUB-03
provider: Divisi 3 — Peminjaman & Layanan
status: MOCK_READY
---
# API Contract SUB-03: Peminjaman Aset Lintas Divisi

## Ketergantungan API
- Mengonsumsi **SUB-01** (`GET /api/v1/sdm/karyawan/{nip}/akses`) untuk validasi hak peminjam & daftar approver unit.
- Mengonsumsi **SUB-02** (`GET /api/v1/assets/katalog`) untuk menampilkan stok barang tanpa duplikasi tabel aset.
MD,
            '03_Estafet-Divisi/01-Catatan-Estafet-Divisi.md' => <<<'MD'
---
type: handoff-ledger
audience: Semua Angkatan (K10 -> K11 -> K12)
---
# Catatan Estafet Proyek Antar Angkatan

> [!info] Prinsip Project-Based Learning
> Proyek ini dirancang modular agar kapan pun suatu angkatan selesai, divisi atau adik kelas berikutnya bisa langsung melanjutkan dari titik terakhir melalui catatan Vault ini.

- **Sudah Live**: `SUB-01` endpoint resolusi peran karyawan (`PR #11`), `SUB-02` katalog aset dasar (`PR #15`), `SUB-03` simpan pengajuan (`PR #20`).
- **Masih Menggunakan Dummy JSON (`MOCK_READY`)**: Daftar approver unit (`SUB-01`) & form pengajuan pinjam pakai katalog dummy (`SUB-03`).
- **Prioritas Lanjut**: Selesaikan kesepakatan error format `OUT_OF_STOCK` pada `api-4` (`SUB-02` ↔ `SUB-03`).
MD,
        ];
    }
}
