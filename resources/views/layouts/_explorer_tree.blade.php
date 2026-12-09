@php
    $vscLevels = config('kurikulum.levels', []);
    $vscAlgoGroups = config('kurikulum.algoritma_groups', []);
    $currentPath = request()->path();
    $isAlgoRoute = request()->routeIs('belajar.kurikulum.algoritma.sub') || $currentPath === 'belajar/kurikulum/algoritma';

    $extMap = [
        'algoritma' => ['ext' => 'algo', 'color' => '#60a5fa'],
        'open-source' => ['ext' => 'sh', 'color' => '#4ade80'],
        'html-css-js' => ['ext' => 'html', 'color' => '#fb923c'],
        'bootstrap' => ['ext' => 'css', 'color' => '#38bdf8'],
        'git' => ['ext' => 'git', 'color' => '#f87171'],
        'php-dasar' => ['ext' => 'php', 'color' => '#a78bfa'],
        'mysql-dasar' => ['ext' => 'sql', 'color' => '#fbbf24'],
        'php-mysql' => ['ext' => 'php', 'color' => '#a78bfa'],
        'php-oop' => ['ext' => 'php', 'color' => '#c084fc'],
        'modul-1' => ['ext' => 'php', 'color' => '#f87171'],
        'modul-2' => ['ext' => 'php', 'color' => '#f87171'],
        'modul-3' => ['ext' => 'blade', 'color' => '#fb923c'],
        'modul-4' => ['ext' => 'php', 'color' => '#fbbf24'],
        'modul-5' => ['ext' => 'php', 'color' => '#38bdf8'],
        'modul-6' => ['ext' => 'php', 'color' => '#4ade80'],
        'keamanan' => ['ext' => 'sec', 'color' => '#f43f5e'],
        'role-management' => ['ext' => 'php', 'color' => '#818cf8'],
        'topik-1-slug' => ['ext' => 'php', 'color' => '#a78bfa'],
        'topik-2-n1' => ['ext' => 'sql', 'color' => '#fbbf24'],
        'topik-3-storage' => ['ext' => 'fs', 'color' => '#38bdf8'],
        'topik-5-accessors' => ['ext' => 'php', 'color' => '#c084fc'],
        'topik-4-transaction' => ['ext' => 'sql', 'color' => '#4ade80'],
        'topik-6-observers' => ['ext' => 'php', 'color' => '#fb923c'],
        'topik-7-middleware' => ['ext' => 'php', 'color' => '#818cf8'],
        'odoo-wordpress' => ['ext' => 'erp', 'color' => '#34d399'],
        'flutter' => ['ext' => 'dart', 'color' => '#22d3ee'],
        'pkl' => ['ext' => 'md', 'color' => '#94a3b8'],
        'ujikom' => ['ext' => 'ukk', 'color' => '#facc15'],
    ];
@endphp

<div class="vsc-explorer-inner">
    <div class="vsc-explorer-header d-flex align-items-center justify-content-between px-3 py-2">
        <span class="text-uppercase fw-bold" style="font-size: 0.68rem; letter-spacing: 0.9px; color: #a1a1aa;">
            EXPLORER : KURIKULUM-RPL
        </span>
        <div class="d-flex gap-1">
            <button type="button" class="btn btn-link p-0 text-secondary vsc-mini-action" title="Buka Semua Folder" onclick="vscExpandAll(true)">
                <i class="bi bi-arrows-expand"></i>
            </button>
            <button type="button" class="btn btn-link p-0 text-secondary vsc-mini-action" title="Tutup Semua Folder" onclick="vscExpandAll(false)">
                <i class="bi bi-arrows-collapse"></i>
            </button>
        </div>
    </div>

    <!-- Root Entry: Peta Kurikulum -->
    <a href="{{ route('belajar.index') }}" class="vsc-item vsc-file {{ request()->routeIs('home') || request()->routeIs('belajar.index') ? 'active' : '' }}" style="padding-left: 14px;">
        <i class="bi bi-map-fill me-2" style="color: #fbbf24;"></i>
        <span class="text-truncate">README-peta-kurikulum.md</span>
    </a>

    <!-- Level Folders -->
    @foreach($vscLevels as $lvl)
        @php
            $levelActive = false;
            foreach ($lvl['modules'] as $mCheck) {
                $targetPath = ltrim((string) parse_url(route($mCheck['route'], $mCheck['route_params']), PHP_URL_PATH), '/');
                if ($currentPath === $targetPath || ($mCheck['slug'] === 'algoritma' && $isAlgoRoute) || ($mCheck['slug'] === 'ujikom' && str_starts_with($currentPath, 'belajar/ukk'))) {
                    $levelActive = true;
                    break;
                }
            }
            $folderSlug = 'lvl-' . $lvl['id'];
            $isOpen = $levelActive || ($lvl['id'] === 1 && (request()->routeIs('home') || request()->routeIs('belajar.index')));
        @endphp

        <div class="vsc-folder {{ $isOpen ? 'open' : '' }}" data-folder="{{ $folderSlug }}">
            <button type="button" class="vsc-item vsc-folder-btn w-100 text-start border-0 bg-transparent" onclick="toggleVscFolder(this)" style="padding-left: 10px;">
                <i class="bi bi-chevron-right vsc-chevron me-1"></i>
                <i class="bi bi-folder-fill vsc-folder-icon me-2" style="color: {{ $lvl['accent'] }};"></i>
                <span class="text-truncate fw-semibold">0{{ $lvl['id'] }}_{{ \Illuminate\Support\Str::slug($lvl['code'] . ' ' . \Illuminate\Support\Str::words($lvl['title'], 3, '')) }}</span>
            </button>

            <div class="vsc-children">
                <div class="vsc-children-inner">
                    <div class="vsc-guide" style="left: 18px;"></div>
                    @foreach($lvl['modules'] as $mod)
                        @php
                            $modUrl = route($mod['route'], $mod['route_params']);
                            $modPath = ltrim((string) parse_url($modUrl, PHP_URL_PATH), '/');
                            $isModActive = $currentPath === $modPath || ($mod['slug'] === 'ujikom' && str_starts_with($currentPath, 'belajar/ukk'));
                            $meta = $extMap[$mod['slug']] ?? ['ext' => 'mod', 'color' => '#94a3b8'];
                        @endphp

                        @if($mod['slug'] === 'algoritma')
                            <!-- Folder Bersarang Khusus Bab 1: 12 Sub-Bab Algoritma -->
                            <div class="vsc-folder {{ $isAlgoRoute ? 'open' : '' }}" data-folder="algo-root">
                                <button type="button" class="vsc-item vsc-folder-btn w-100 text-start border-0 bg-transparent {{ $currentPath === 'belajar/kurikulum/algoritma' ? 'active' : '' }}" onclick="toggleVscFolder(this)" style="padding-left: 24px;">
                                    <i class="bi bi-chevron-right vsc-chevron me-1"></i>
                                    <i class="bi bi-folder-fill vsc-folder-icon me-2" style="color: #60a5fa;"></i>
                                    <span class="text-truncate">01_logika-algoritma</span>
                                </button>
                                <div class="vsc-children">
                                    <div class="vsc-children-inner">
                                        <div class="vsc-guide" style="left: 32px;"></div>
                                        <a href="{{ route('belajar.kurikulum.show', 'algoritma') }}" class="vsc-item vsc-file {{ $currentPath === 'belajar/kurikulum/algoritma' ? 'active' : '' }}" style="padding-left: 40px;">
                                            <i class="bi bi-grid-fill me-2" style="color: #93c5fd;"></i>
                                            <span class="text-truncate">index-12-subbab.hub</span>
                                        </a>
                                        @foreach($vscAlgoGroups as $gIdx => $grp)
                                            @php
                                                $grpActive = false;
                                                foreach ($grp['items'] as $gi) {
                                                    if ($currentPath === 'belajar/kurikulum/algoritma/' . $gi['slug']) {
                                                        $grpActive = true;
                                                        break;
                                                    }
                                                }
                                            @endphp
                                            <div class="vsc-folder {{ $grpActive ? 'open' : '' }}" data-folder="algo-grp-{{ $gIdx }}">
                                                <button type="button" class="vsc-item vsc-folder-btn w-100 text-start border-0 bg-transparent" onclick="toggleVscFolder(this)" style="padding-left: 36px;">
                                                    <i class="bi bi-chevron-right vsc-chevron me-1"></i>
                                                    <i class="bi bi-folder2-open me-2" style="color: {{ $grp['color'] }};"></i>
                                                    <span class="text-truncate">{{ strtolower(str_replace(' ', '-', $grp['code'])) }}</span>
                                                </button>
                                                <div class="vsc-children">
                                                    <div class="vsc-children-inner">
                                                        <div class="vsc-guide" style="left: 44px;"></div>
                                                        @foreach($grp['items'] as $sub)
                                                            @php $subActive = $currentPath === 'belajar/kurikulum/algoritma/' . $sub['slug']; @endphp
                                                            <a href="{{ route('belajar.kurikulum.algoritma.sub', $sub['slug']) }}"
                                                               class="vsc-item vsc-file {{ $subActive ? 'active' : '' }}"
                                                               style="padding-left: 52px;"
                                                               title="{{ $sub['num'] }}. {{ $sub['title'] }}">
                                                                <span class="vsc-ext me-2" style="color: #60a5fa;">{{ $sub['slug'] === 'flowchart-standar' ? 'svg' : 'alg' }}</span>
                                                                <span class="text-truncate">{{ str_pad((string) $sub['num'], 2, '0', STR_PAD_LEFT) }}-{{ $sub['slug'] }}</span>
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @else
                            <a href="{{ $modUrl }}"
                               class="vsc-item vsc-file {{ $isModActive ? 'active' : '' }}"
                               style="padding-left: 28px;"
                               title="#{{ $mod['step'] }} {{ $mod['title'] }}">
                                <span class="vsc-ext me-2" style="color: {{ $meta['color'] }};">{{ $meta['ext'] }}</span>
                                <span class="text-truncate">{{ str_pad((string) $mod['step'], 2, '0', STR_PAD_LEFT) }}-{{ $mod['slug'] }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
</div>
