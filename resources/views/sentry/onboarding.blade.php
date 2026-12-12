@extends('layouts.sentry')

@section('title', 'Menunggu Penempatan Tim — Majastic Sentry')

@section('content')
<div class="relative min-h-[calc(100vh-4rem)] flex items-center justify-center px-4 sm:px-6 lg:px-8 py-12 overflow-hidden bg-slate-50">
    {{-- Subtle atmospheric background accents --}}
    <div class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="absolute -top-24 -left-24 w-80 h-80 rounded-full bg-indigo-100/70 blur-3xl"></div>
        <div class="absolute -bottom-24 -right-24 w-96 h-96 rounded-full bg-sky-100/60 blur-3xl"></div>
    </div>

    <div class="relative w-full max-w-2xl bg-white/95 backdrop-blur-sm border border-slate-200 rounded-3xl shadow-xl overflow-hidden">
        {{-- Top gradient status header --}}
        <div class="bg-slate-900 px-6 sm:px-8 py-6 text-white relative overflow-hidden">
            <div class="absolute right-6 top-6 w-24 h-24 rounded-full bg-indigo-500/20 blur-2xl"></div>
            <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-400/15 border border-amber-300/30 text-amber-200 text-[11px] font-mono font-semibold">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-300 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-400"></span>
                    </span>
                    MENUNGGU PENEMPATAN TIM
                </div>
                <span class="text-[11px] font-mono text-slate-400">{{ $user->email }}</span>
            </div>

            <div class="relative z-10 mt-4 flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-slate-800 border border-slate-700 flex items-center justify-center text-2xl shrink-0">
                    {{ $user->avatar ?? '👤' }}
                </div>
                <div>
                    <h1 class="text-lg sm:text-xl font-bold tracking-tight text-white">
                        Halo, {{ $user->displayName() }}!
                    </h1>
                    <p class="text-xs text-slate-300 mt-0.5 leading-relaxed">
                        @if($project)
                            Akunmu terhubung ke projek <strong class="text-white">{{ $project->name }}</strong>, tetapi kamu belum dimasukkan ke kelompok mana pun.
                        @else
                            Akunmu sudah terdaftar di sistem, tetapi belum dimasukkan ke kelompok mana pun oleh Mentor.
                        @endif
                    </p>
                </div>
            </div>
        </div>

        {{-- Body content --}}
        <div class="p-6 sm:p-8 space-y-6">
            {{-- Callout instruction --}}
            <div class="rounded-2xl bg-amber-50/80 border border-amber-200 p-4 flex items-start gap-3">
                <div class="w-8 h-8 rounded-xl bg-amber-100 border border-amber-200 flex items-center justify-center text-amber-700 text-sm font-bold shrink-0">
                    ⏳
                </div>
                <div class="space-y-1">
                    <h2 class="text-xs font-bold text-amber-950">Akun Belum Masuk Kelompok</h2>
                    <p class="text-xs text-amber-900/90 leading-relaxed">
                        Penentuan <strong>Kelompok</strong> dan <strong>Role Developer</strong> dikelola langsung oleh Mentor / Guru (<code class="font-mono font-semibold">.internal</code> / <code class="font-mono font-semibold">.smk</code>) agar pembagian tim terjaga adil dan terarah. Silakan tunggu penempatan atau hubungi Mentor jika kelompokmu sudah dibentuk.
                    </p>
                </div>
            </div>

            {{-- Progress steps --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3.5 space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-mono font-bold text-emerald-700 uppercase">Tahap 1</span>
                        <span class="text-emerald-600 text-xs font-bold">✓ Selesai</span>
                    </div>
                    <div class="text-xs font-bold text-slate-900">Akun Terverifikasi</div>
                    <p class="text-[11px] text-slate-500">Kredensial <code class="font-mono">.tefa</code> sudah aktif di sesi terpadu.</p>
                </div>

                <div class="rounded-xl border border-amber-300 bg-amber-50/60 p-3.5 space-y-1 ring-1 ring-amber-200/70">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-mono font-bold text-amber-800 uppercase">Tahap 2</span>
                        <span class="text-amber-700 text-xs font-bold">Menunggu</span>
                    </div>
                    <div class="text-xs font-bold text-slate-900">Penempatan Mentor</div>
                    <p class="text-[11px] text-slate-600">Mentor menempatkanmu ke kelompok &amp; menetapkan role tugas.</p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-1 opacity-75">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-mono font-bold text-slate-500 uppercase">Tahap 3</span>
                        <span class="text-slate-400 text-xs font-semibold">Terkunci</span>
                    </div>
                    <div class="text-xs font-bold text-slate-700">Workspace Kelompok</div>
                    <p class="text-[11px] text-slate-500">Papan Tugas, Use Case &amp; Endpoint kelompokmu siap diakses.</p>
                </div>
            </div>

            {{-- Primary actions --}}
            <div class="pt-2 border-t border-slate-100 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('eskul.index') }}"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-xs transition"
                    >
                        <span>Cek Status Penempatan</span>
                        <span>&rarr;</span>
                    </a>
                    <a
                        href="{{ route('belajar.index') }}"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 text-xs font-semibold transition"
                    >
                        <span>Buka Portal Belajar Sambil Menunggu</span>
                    </a>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <button
                        type="button"
                        onclick="openSentryModal('changeOwnPasswordModal')"
                        class="px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer"
                    >
                        Ganti Password
                    </button>
                    <form action="{{ route('eskul.logout') }}" method="POST">
                        @csrf
                        <button
                            type="submit"
                            class="px-3 py-2 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold cursor-pointer"
                        >
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
