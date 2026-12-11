@extends('layouts.sentry')

@section('title', 'Onboarding Role Dev — Majastic Sentry')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-lg p-6 sm:p-8 space-y-6">
        <div class="space-y-1.5 border-b border-slate-100 pb-4">
            <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-indigo-700 bg-indigo-50 border border-indigo-200 px-2.5 py-0.5 rounded-full">
                Onboarding Anggota Baru
            </div>
            <h1 class="text-xl font-bold text-slate-900">
                Selamat Datang, {{ $user->displayName() }}
            </h1>
            <p class="text-xs text-slate-600 leading-relaxed">
                Akunmu (<code class="font-mono text-slate-800">{{ $user->email }}</code>) sudah terdaftar pada proyek <strong>{{ $project->name }}</strong>.
                Pilih peran developer yang akan kamu jalankan agar tim &amp; Mentor dapat menandai tugasmu dengan tepat.
            </p>
        </div>

        <form action="{{ route('eskul.onboarding.store') }}" method="POST" class="space-y-5">
            @csrf

            <div class="space-y-2">
                <label class="block text-xs font-bold text-slate-800">Pilih Role Dev di Proyek Ini *</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($devRoles as $r)
                        <label class="relative cursor-pointer block">
                            <input type="radio" name="role" value="{{ $r }}" required class="peer sr-only">
                            <div class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50/50 transition-all hover:border-slate-400 peer-checked:border-slate-900 peer-checked:bg-indigo-50/50 peer-checked:ring-2 peer-checked:ring-slate-900/15 peer-checked:[&_.role-dot]:opacity-100 peer-checked:[&_.role-ring]:border-slate-900">
                                <span class="role-ring mt-0.5 w-4 h-4 rounded-full border-2 border-slate-300 flex items-center justify-center shrink-0">
                                    <span class="role-dot w-2 h-2 rounded-full bg-slate-900 opacity-0 transition-opacity"></span>
                                </span>
                                <div>
                                    <div class="font-mono text-xs font-bold text-slate-900">{{ $r }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        Penanda spesialisasi tugas &amp; kolaborasi tim pada proyek ini.
                                    </div>
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 space-y-3">
                <div>
                    <div class="text-xs font-bold text-slate-800">Perbarui Password Akun (Opsional)</div>
                    <p class="text-[11px] text-slate-500">Jika saat ini kamu masih memakai password bawaan dari Mentor, disarankan menggantinya sekarang.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Password Baru</label>
                        <input type="password" name="new_password" placeholder="Kosongkan jika tidak ganti" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" minlength="6">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Konfirmasi Password Baru</label>
                        <input type="password" name="new_password_confirmation" placeholder="Ulangi password baru" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" minlength="6">
                    </div>
                </div>
            </div>

            <div class="pt-2 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <span class="text-[11px] text-slate-400">Penempatan divisi diatur oleh Mentor / Guru (<code class="font-mono">.internal</code> / <code class="font-mono">.smk</code>).</span>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-sm cursor-pointer">
                    Simpan Role &amp; Masuk Proyek &rarr;
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
