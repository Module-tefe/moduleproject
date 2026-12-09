@extends('layouts.sentry')

@section('title', 'Masuk — Majastic Sentry')

@section('content')
<div class="flex-1 flex flex-col justify-center py-8 sm:py-12 px-4 sm:px-6 lg:px-8">
    <div class="mx-auto w-full max-w-4xl">

        <!-- LIVE CROSS-TAB SSO CACHE DETECTOR -->
        <div id="sentrySsoCacheBanner" class="hidden mb-4 bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-2xl text-xs items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                <span id="sentrySsoCacheText">Memeriksa cache autentikasi terpadu...</span>
            </div>
            <span class="font-mono text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 shrink-0">
                SSO CACHE
            </span>
        </div>

        <div class="bg-white border border-slate-200 rounded-3xl shadow-xl overflow-hidden grid grid-cols-1 lg:grid-cols-12">

            <!-- LEFT: SENTRY CONTROL CENTER ARCHITECTURAL PANEL -->
            <div class="lg:col-span-5 bg-slate-900 text-white p-7 sm:p-9 flex flex-col justify-between relative overflow-hidden">
                <div class="relative z-10 space-y-6">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-white text-slate-900 flex items-center justify-center font-extrabold text-lg shadow-sm">
                                M
                            </div>
                            <div>
                                <div class="font-bold text-sm tracking-tight text-white">Majastic Sentry</div>
                                <div class="text-[11px] font-mono text-emerald-400">CONTROL CENTER</div>
                            </div>
                        </div>
                        <span class="text-[10px] font-mono px-2 py-1 rounded-lg bg-slate-800 border border-slate-700 text-slate-300">
                            UNIFIED AUTH
                        </span>
                    </div>

                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-white leading-snug">
                            Workspace Multi-Projek &amp; API Contract Ekskul
                        </h1>
                        <p class="mt-2 text-xs text-slate-300 leading-relaxed">
                            Satu akun terintegrasi dengan Portal Belajar. Jika kamu sudah masuk di Portal Belajar sebelumnya, sesi &amp; cache browser akan langsung dikenali di sini.
                        </p>
                    </div>

                    <div class="space-y-3 pt-2">
                        <div class="p-3 rounded-2xl bg-slate-800/80 border border-slate-700/80 flex items-start gap-2.5">
                            <span class="mt-0.5 w-2 h-2 rounded-full bg-emerald-400 shrink-0"></span>
                            <div class="text-[11px]">
                                <div class="font-semibold text-white">Mentor / Lead (.internal)</div>
                                <div class="text-slate-400 mt-0.5">Kontrol penuh multi-projek, verifikasi PR, Sprint, &amp; Vault Obsidian.</div>
                            </div>
                        </div>
                        <div class="p-3 rounded-2xl bg-slate-800/80 border border-slate-700/80 flex items-start gap-2.5">
                            <span class="mt-0.5 w-2 h-2 rounded-full bg-sky-400 shrink-0"></span>
                            <div class="text-[11px]">
                                <div class="font-semibold text-white">Developer Anggota (.tefa)</div>
                                <div class="text-slate-400 mt-0.5">Terisolasi per projek aktif &amp; onboarding role otomatis saat login pertama.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="relative z-10 mt-8 pt-4 border-t border-slate-800 flex items-center justify-between text-[11px] text-slate-400">
                    <span class="font-mono">Single Sign-On Ready</span>
                    <a href="{{ route('belajar.login') }}" class="text-sky-400 font-semibold hover:underline">
                        Login versi Portal Belajar &rarr;
                    </a>
                </div>
            </div>

            <!-- RIGHT: LOGIN CREDENTIALS CONSOLE FORM -->
            <div class="lg:col-span-7 p-7 sm:p-10 flex flex-col justify-center">
                <div class="mb-6">
                    <div class="inline-flex items-center gap-1.5 text-[11px] font-mono font-semibold text-slate-500 uppercase tracking-wider">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-900"></span>
                        Sesi Terpadu Majastic
                    </div>
                    <h2 class="mt-1 text-xl font-bold text-slate-900 tracking-tight">Masuk ke Workspace</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Masukkan email dan password akun yang sudah dibuat oleh Mentor.
                    </p>
                </div>

                <form action="{{ route('eskul.login.process') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    @if(!empty($redirectTarget))
                        <input type="hidden" name="redirect" value="{{ $redirectTarget }}">
                    @endif

                    <div>
                        <label for="sentryEmailInput" class="font-semibold text-slate-700 block mb-1.5">Email Akun</label>
                        <input
                            id="sentryEmailInput"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="nama@majastic.internal atau nama@majastic.tefa"
                            class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-xs font-mono bg-slate-50/50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900 transition"
                            required
                            autofocus
                        >
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="loginPwdField" class="font-semibold text-slate-700">Password</label>
                            <button type="button" onclick="toggleLoginPwd()" id="toggleLoginPwdBtn" class="text-[11px] font-semibold text-slate-500 hover:text-slate-900 cursor-pointer">
                                Tampilkan
                            </button>
                        </div>
                        <input
                            type="password"
                            id="loginPwdField"
                            name="password"
                            placeholder="Masukkan password akun Anda"
                            class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-xs font-mono bg-slate-50/50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900 transition"
                            required
                        >
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <input type="hidden" name="remember" value="0">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                name="remember"
                                value="1"
                                checked
                                class="rounded border-slate-300 text-slate-900 focus:ring-slate-900"
                            >
                            <span>Ingat sesi &amp; cache SSO di browser ini (30 hari)</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        class="w-full flex items-center justify-center gap-2 py-3 px-4 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl text-xs transition-all shadow-sm cursor-pointer mt-2"
                    >
                        <span>Masuk ke Workspace</span>
                        <span>&rarr;</span>
                    </button>
                </form>

                <div class="mt-6 pt-4 border-t border-slate-100 text-[11px] text-slate-500 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <p>
                        Pendaftaran publik ditutup. Akun dibuat langsung oleh Mentor (<code class="font-mono text-slate-700">.internal</code>).
                    </p>
                    <a href="{{ route('belajar.login') }}" class="text-indigo-600 font-semibold hover:underline shrink-0">
                        &larr; Masuk via Portal Belajar
                    </a>
                </div>
            </div>

        </div>

        <p class="mt-4 text-center text-[11px] text-slate-400">
            Internal Control Center • Majastic Developer Ecosystem
        </p>
    </div>
</div>

@push('scripts')
<script>
    function toggleLoginPwd() {
        const input = document.getElementById('loginPwdField');
        const btn = document.getElementById('toggleLoginPwdBtn');
        if (!input || !btn) return;
        const hidden = input.type === 'password';
        input.type = hidden ? 'text' : 'password';
        btn.textContent = hidden ? 'Sembunyikan' : 'Tampilkan';
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (!window.MajasticSSOCache) return;
        const banner = document.getElementById('sentrySsoCacheBanner');
        const text = document.getElementById('sentrySsoCacheText');

        window.MajasticSSOCache.probeActiveSession(
            'sentry',
            @json($redirectTarget ?? null),
            function (data, fromLocalHint) {
                if (!banner || !text) return;
                banner.classList.remove('hidden');
                banner.classList.add('flex');
                if (fromLocalHint) {
                    text.innerHTML = 'Cache sesi lokal terdeteksi (<strong>' + (data.email || '') + '</strong>) — memeriksa otentikasi ke server...';
                } else {
                    text.innerHTML = 'Sesi terpadu aktif sebagai <strong>' + (data.name || '') + '</strong> (<code class="font-mono">' + (data.email || '') + '</code>) — masuk otomatis ke Majastic Sentry...';
                }
            },
            function () {
                if (banner) {
                    banner.classList.add('hidden');
                    banner.classList.remove('flex');
                }
            }
        );
    });
</script>
@endpush
@endsection
