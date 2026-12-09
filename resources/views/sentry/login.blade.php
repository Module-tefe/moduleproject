@extends('layouts.sentry')

@section('title', 'Masuk — Majastic Sentry')

@section('content')
<div class="min-h-screen flex flex-col justify-center py-12 px-4 sm:px-6 lg:px-8 bg-slate-50">
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
        <div class="mx-auto w-12 h-12 rounded-2xl bg-slate-900 text-white flex items-center justify-center font-bold text-xl shadow-md">
            M
        </div>
        <h1 class="mt-4 text-xl font-bold tracking-tight text-slate-900">Majastic Sentry</h1>
        <p class="mt-1 text-xs text-slate-500">
            Masuk ke Control Center Multi-Projek &amp; API Contract Tim Developer
        </p>
    </div>

    <div class="mt-6 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-6 sm:px-9 shadow-xl border border-slate-200/80 rounded-2xl space-y-5">
            <form action="{{ route('eskul.login.process') }}" method="POST" class="space-y-4 text-xs">
                @csrf

                <div>
                    <label class="font-semibold text-slate-700 block mb-1">Email Akun:</label>
                    <input
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="nama@majastic.internal atau nama@majastic.tefa"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-xs font-mono focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900"
                        required
                        autofocus
                    >
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="font-semibold text-slate-700">Password:</label>
                        <button type="button" onclick="toggleLoginPwd()" id="toggleLoginPwdBtn" class="text-[11px] font-semibold text-slate-500 hover:text-slate-900 cursor-pointer">
                            Tampilkan
                        </button>
                    </div>
                    <input
                        type="password"
                        id="loginPwdField"
                        name="password"
                        placeholder="Masukkan password akun Anda"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-xs font-mono focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900"
                        required
                    >
                </div>

                <button
                    type="submit"
                    class="w-full flex items-center justify-center gap-2 py-2.5 px-4 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl text-xs transition-all shadow-sm cursor-pointer"
                >
                    <span>Masuk ke Workspace</span>
                    <span>&rarr;</span>
                </button>
            </form>

            <div class="pt-4 border-t border-slate-100 text-[11px] text-slate-500 space-y-1.5">
                <p>Pendaftaran publik ditutup. Akun dibuat langsung oleh Mentor (<code class="font-mono text-slate-700">.internal</code>) pada database setelah konfirmasi keanggotaan.</p>
                <a href="{{ route('belajar.index') }}" class="inline-block text-indigo-600 font-semibold hover:underline">
                    &larr; Kembali ke Portal Belajar Laravel
                </a>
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
</script>
@endpush
@endsection
