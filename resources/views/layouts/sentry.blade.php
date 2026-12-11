<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Majastic Sentry — Workspace')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">

    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['Inter', 'system-ui', 'sans-serif'],
                            mono: ['JetBrains Mono', 'monospace'],
                        }
                    }
                }
            }
        </script>
    @endif
    @stack('styles')
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex flex-col font-sans antialiased">
    @php
        $authUser = $sentryUser ?? null;
        $activeProj = $sentryProject ?? null;
        $activeMem = $sentryMembership ?? null;
        $availProjects = $sentryAvailableProjects ?? collect();
        $isInternal = $authUser && $authUser->isInternal();
        $inOnboarding = request()->routeIs('eskul.onboarding*');
    @endphp

    @if($authUser)
        <!-- STICKY STUDIO HEADER -->
        <header class="sticky top-0 z-30 bg-white border-b border-slate-200 shadow-xs">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16 gap-3">

                    <!-- LEFT: BRAND + MULTI-PROJECT SWITCHER -->
                    <div class="relative flex items-center gap-2.5 shrink-0">
                        <button
                            type="button"
                            onclick="toggleMenu('workspaceMenu')"
                            class="flex items-center gap-2.5 text-left rounded-xl p-1 -ml-1 hover:bg-slate-100 transition-colors cursor-pointer"
                        >
                            <div class="w-9 h-9 rounded-xl bg-slate-900 text-white flex items-center justify-center font-bold text-sm shadow-sm shrink-0">
                                M
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-slate-900 text-sm tracking-tight">Majastic Sentry</span>
                                    @if($activeProj)
                                        <span class="hidden sm:inline-block text-[10px] font-medium text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded truncate max-w-[160px]">
                                            {{ $activeProj->name }}
                                        </span>
                                    @endif
                                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </div>
                                <div class="flex items-center gap-1.5 text-[10px] text-slate-400 mt-0.5">
                                    <span class="w-1.5 h-1.5 rounded-full {{ ($activeProj?->status ?? 'ACTIVE') === 'ACTIVE' ? 'bg-emerald-500' : 'bg-amber-500' }} shrink-0"></span>
                                    <span>{{ $isInternal ? 'Authority: ' . $authUser->tierLabel() . ' (Full Access)' : 'Dev (.tefa)' . ($activeMem?->role ? ' • ' . $activeMem->role : '') }}</span>
                                </div>
                            </div>
                        </button>

                        <!-- DROPDOWN MULTI-PROJECT & WORKSPACE SWITCHER -->
                        <div id="workspaceMenu" class="hidden absolute left-0 top-14 w-80 bg-white border border-slate-200 rounded-2xl shadow-xl p-2 z-50 text-xs">
                            <div class="px-2.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                {{ $isInternal ? 'Daftar Projek (Akses Penuh .internal)' : 'Projek Kamu' }}
                            </div>

                            <div class="max-h-60 overflow-y-auto space-y-1">
                                @foreach($availProjects as $projItem)
                                    @php $isCurProj = $activeProj && $activeProj->id === $projItem->id; @endphp
                                    <form action="{{ route('eskul.projects.switch', $projItem->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="w-full text-left flex items-center justify-between px-3 py-2 rounded-xl transition-colors cursor-pointer {{ $isCurProj ? 'bg-slate-900 text-white font-semibold' : 'hover:bg-slate-50 text-slate-700' }}">
                                            <div class="min-w-0 pr-2">
                                                <div class="truncate">{{ $projItem->name }}</div>
                                                <div class="text-[10px] {{ $isCurProj ? 'text-slate-300' : 'text-slate-400' }} font-mono">
                                                    {{ $projItem->status }} • {{ $projItem->multi_division_mode ? 'Multi Divisi' : 'Tim Tunggal' }}
                                                </div>
                                            </div>
                                            @if($isCurProj)
                                                <span class="text-[10px] bg-emerald-500 text-slate-950 px-1.5 py-0.5 rounded font-bold shrink-0">Aktif</span>
                                            @endif
                                        </button>
                                    </form>
                                @endforeach
                            </div>

                            @if($isInternal)
                                <div class="border-t border-slate-100 my-1.5"></div>
                                <a href="{{ route('eskul.projects.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-indigo-50 text-indigo-700 font-semibold">
                                    <span>Kelola &amp; Buat Projek Baru</span>
                                    <span>&rarr;</span>
                                </a>
                            @endif

                            <div class="border-t border-slate-100 my-1.5"></div>
                            <a href="{{ route('belajar.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-600 font-medium">
                                <span>Portal Belajar Laravel</span>
                                <span class="text-slate-400">&rarr;</span>
                            </a>
                        </div>
                    </div>

                    @if(! $inOnboarding)
                        <!-- CENTER: DESKTOP 5-TAB NAVIGATION -->
                        <nav class="hidden xl:flex items-center gap-1 bg-slate-100/80 p-1 rounded-xl shrink-0">
                            <a href="{{ route('eskul.index') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('eskul.index') ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-900' }}">
                                Papan Tugas
                            </a>
                            <a href="{{ route('eskul.use-cases') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('eskul.use-cases') ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-900' }}">
                                Master Data &amp; API Contract
                            </a>
                            <a href="{{ route('eskul.obsidian') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('eskul.obsidian*') ? 'bg-white text-purple-700 shadow-sm' : 'text-slate-500 hover:text-purple-700' }}">
                                Vault Obsidian
                            </a>
                            <a href="{{ route('eskul.sprint') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('eskul.sprint*') ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-900' }}">
                                Sprint &amp; Histori
                            </a>
                            <a href="{{ route('eskul.guardrail') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('eskul.guardrail*') ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-500 hover:text-slate-900' }}">
                                Guardrail PR
                            </a>
                            <a href="{{ route('eskul.kelompok') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('eskul.kelompok*') ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-900' }}">
                                Tim &amp; Projek
                            </a>
                            @if($isInternal)
                                <a href="{{ route('eskul.export-obsidian') }}" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('eskul.export-obsidian*') ? 'bg-purple-600 text-white shadow-sm' : 'text-purple-700 hover:text-purple-900 hover:bg-purple-50' }}">
                                    <span>Tarik ke Obsidian</span>
                                    <span class="text-[9px] {{ request()->routeIs('eskul.export-obsidian*') ? 'bg-purple-700/60 text-purple-100' : 'bg-purple-100 text-purple-700' }} px-1 rounded font-mono">.internal</span>
                                </a>
                            @endif
                        </nav>
                    @endif

                    <!-- RIGHT: AUTHENTICATED USER PILL -->
                    <div class="flex items-center gap-2 shrink-0">
                        <div class="relative">
                            <button
                                type="button"
                                onclick="toggleMenu('userMenu')"
                                class="flex items-center gap-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-800 text-xs font-medium py-1 px-2.5 rounded-xl transition-colors max-w-[220px] cursor-pointer"
                            >
                                <span class="text-sm shrink-0">{{ $authUser->avatar ?? '👤' }}</span>
                                <span class="truncate font-semibold">{{ $authUser->displayName() }}</span>
                                <span class="hidden sm:inline text-[10px] font-mono px-1.5 py-0.2 rounded border {{ $isInternal ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200' }} truncate">
                                    {{ $isInternal ? 'MENTOR' : ($activeMem?->role ?: 'ONBOARDING') }}
                                </span>
                                <svg class="w-3 h-3 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <div id="userMenu" class="hidden absolute right-0 mt-2 w-64 bg-white border border-slate-200 rounded-2xl shadow-xl p-2.5 z-50 text-xs space-y-2">
                                <div class="px-2 py-1.5 border-b border-slate-100 pb-2">
                                    <p class="font-bold text-slate-900 truncate">{{ $authUser->displayName() }}</p>
                                    <p class="text-[11px] font-mono text-slate-500 truncate">{{ $authUser->email }}</p>
                                    <div class="mt-1.5 flex flex-wrap gap-1">
                                        <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded {{ $isInternal ? 'bg-slate-900 text-white' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' }}">
                                            {{ $isInternal ? $authUser->tierLabel() . ' — Full Authority' : '.tefa (' . ($activeMem?->role ?? 'Belum pilih role') . ')' }}
                                        </span>
                                        @if($activeMem?->division)
                                            <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">
                                                {{ $activeMem->division->code }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <button type="button" onclick="openSentryModal('changeOwnPasswordModal'); toggleMenu('userMenu');" class="w-full text-left px-2.5 py-1.5 rounded-lg text-slate-700 hover:bg-slate-100 font-medium cursor-pointer">
                                    Ubah Password Akun
                                </button>

                                <form action="{{ route('eskul.logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-2.5 py-1.5 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer">
                                        Keluar (Logout)
                                    </button>
                                </form>
                            </div>
                        </div>

                        @if(! $inOnboarding)
                            <button type="button" onclick="toggleMenu('mobileNavDrawer')" class="xl:hidden p-2 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                                </svg>
                            </button>
                        @endif
                    </div>
                </div>

                @if(! $inOnboarding)
                    <!-- Mobile / Tablet Nav -->
                    <div id="mobileNavDrawer" class="hidden xl:hidden pb-3 pt-1 border-t border-slate-100">
                        <div class="flex flex-wrap gap-1.5">
                            <a href="{{ route('eskul.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('eskul.index') ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' }}">Papan Tugas</a>
                            <a href="{{ route('eskul.use-cases') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('eskul.use-cases') ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' }}">Master Data &amp; API Contract</a>
                            <a href="{{ route('eskul.obsidian') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('eskul.obsidian*') ? 'bg-purple-600 text-white' : 'bg-slate-100 text-slate-700' }}">Vault Obsidian</a>
                            <a href="{{ route('eskul.sprint') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('eskul.sprint*') ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' }}">Sprint &amp; Histori</a>
                            <a href="{{ route('eskul.guardrail') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('eskul.guardrail*') ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700' }}">Guardrail PR</a>
                            <a href="{{ route('eskul.kelompok') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('eskul.kelompok*') ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' }}">Tim &amp; Projek</a>
                            @if($isInternal)
                                <a href="{{ route('eskul.export-obsidian') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('eskul.export-obsidian*') ? 'bg-purple-600 text-white' : 'bg-purple-100 text-purple-800' }}">Tarik ke Obsidian</a>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </header>
    @endif

    <!-- FLASH MESSAGES & WAITING DIVISION NOTICE -->
    <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-4 space-y-2">
        @if($authUser && $authUser->isTefa() && $activeProj?->multi_division_mode && $activeMem && ! $activeMem->needsOnboarding() && ! $activeMem->division_id && ! $inOnboarding)
            <div class="bg-amber-50 border border-amber-200 text-amber-900 px-4 py-2.5 rounded-xl text-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <span class="font-bold">Menunggu Penempatan Divisi:</span>
                    <span>Role kamu sudah tercatat sebagai <code class="font-mono font-bold">{{ $activeMem->role }}</code>. Hubungi Mentor / Guru (<code class="font-mono">.internal</code> / <code class="font-mono">.smk</code>) untuk ditempatkan ke salah satu Divisi agar dapat mengerjakan task &amp; PR.</span>
                </div>
                <a href="{{ route('eskul.obsidian') }}" class="px-3 py-1 rounded-lg bg-amber-900 text-white font-semibold shrink-0 text-[11px]">Baca Vault Obsidian &rarr;</a>
            </div>
        @endif

        @if(session('sentry_success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs font-medium flex items-center justify-between">
                <span>✅ {{ session('sentry_success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 font-bold ml-3">&times;</button>
            </div>
        @endif

        @if(session('sentry_error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-xs font-medium flex items-center justify-between">
                <span>⚠️ {{ session('sentry_error') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 font-bold ml-3">&times;</button>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-xs">
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <!-- MAIN CONTENT -->
    <main class="flex-1 w-full">
        @yield('content')
    </main>

    @if($authUser)
        <!-- MODAL UBAH PASSWORD SENDIRI -->
        <div id="changeOwnPasswordModal" data-sentry-modal class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
            <form action="{{ route('eskul.password.update') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-5 space-y-3.5 max-h-[90vh] overflow-y-auto">
                @csrf
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="font-bold text-sm text-slate-900">Ubah Password Akun ({{ $authUser->displayName() }})</h3>
                    <button type="button" onclick="closeSentryModal('changeOwnPasswordModal')" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">&times;</button>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Password Saat Ini *</label>
                    <input type="password" name="current_password" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Password Baru (min. 6 karakter) *</label>
                    <input type="password" name="new_password" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" required minlength="6">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Password Baru *</label>
                    <input type="password" name="new_password_confirmation" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" required minlength="6">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeSentryModal('changeOwnPasswordModal')" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-1.5 rounded-xl text-xs font-semibold bg-slate-900 text-white cursor-pointer">Simpan Password</button>
                </div>
            </form>
        </div>

        <footer class="border-t border-slate-200 bg-white py-4 mt-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                <div class="flex items-center gap-2">
                    <span class="font-semibold text-slate-700">Majastic Sentry</span>
                    <span>•</span>
                    <span>Control Center Multi-Projek, API Contract &amp; Vault Obsidian</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-[11px] uppercase tracking-wider text-slate-400">by:</span>
                    <img src="{{ asset('images/majastic-studio.png') }}" alt="Majastic Studio" class="h-6 w-auto">
                    <span class="font-mono font-bold text-slate-800 text-[11px]">MAJASTIC STUDIO</span>
                </div>
            </div>
        </footer>
    @endif

    <script>
        function openSentryModal(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.remove('hidden');
            el.classList.add('flex');
        }

        function closeSentryModal(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.add('hidden');
            el.classList.remove('flex');
        }

        function toggleMenu(id) {
            const target = document.getElementById(id);
            if (!target) return;
            ['workspaceMenu', 'userMenu'].forEach(menuId => {
                if (menuId !== id) {
                    const other = document.getElementById(menuId);
                    if (other) other.classList.add('hidden');
                }
            });
            target.classList.toggle('hidden');
        }

        document.addEventListener('click', function(e) {
            const ws = document.getElementById('workspaceMenu');
            const um = document.getElementById('userMenu');
            if (ws && !ws.contains(e.target) && !e.target.closest('button[onclick*="workspaceMenu"]')) {
                ws.classList.add('hidden');
            }
            if (um && !um.contains(e.target) && !e.target.closest('button[onclick*="userMenu"]')) {
                um.classList.add('hidden');
            }

            if (e.target && e.target.hasAttribute && e.target.hasAttribute('data-sentry-modal')) {
                closeSentryModal(e.target.id);
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('[data-sentry-modal]:not(.hidden)').forEach(function (modal) {
                    closeSentryModal(modal.id);
                });
            }
        });
    </script>
    @include('partials.sso_cache_sync', [
        'ssoPayload' => $authUser ? [
            'name' => $authUser->displayName(),
            'email' => $authUser->email,
            'tier_label' => $authUser->tierLabel(),
            'project_name' => $activeProj?->name,
        ] : null,
    ])
    @stack('scripts')
</body>
</html>
