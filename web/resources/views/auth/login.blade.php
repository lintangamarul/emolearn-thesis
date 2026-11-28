@extends('layouts.app')

@section('content')
<div class="max-w-md mx-auto mt-6">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="mb-5">
            <span class="text-xs font-semibold uppercase tracking-wider text-indigo-600">Platform EmoLearn</span>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Masuk ke Sistem Refleksi Interaksi Pembelajaran Digital</h1>
            <p class="text-xs text-slate-500 mt-1">Analisis Sentimen (3 Kelas) & Deteksi Emosi Siswa (6 Kelas) menggunakan Multitask IndoBERT-CNN Berbasis Explainable AI (XAI).</p>
        </div>

        <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', 'guru@emolearn.id') }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kata Sandi</label>
                <input type="password" name="password" value="password" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 rounded-lg text-sm transition">
                Masuk
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-200">
            <div class="text-xs font-semibold text-slate-600 mb-2">Akses Cepat Akun Demo (1 Klik):</div>
            <div class="grid grid-cols-3 gap-2">
                <form action="{{ route('login.demo') }}" method="POST">
                    @csrf
                    <input type="hidden" name="email" value="guru@emolearn.id">
                    <button type="submit" class="w-full py-2 px-2 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-800 text-xs font-semibold">
                        Guru SMP
                    </button>
                </form>

                <form action="{{ route('login.demo') }}" method="POST">
                    @csrf
                    <input type="hidden" name="email" value="murid1@emolearn.id">
                    <button type="submit" class="w-full py-2 px-2 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-semibold">
                        Siswa SMP
                    </button>
                </form>

                <form action="{{ route('login.demo') }}" method="POST">
                    @csrf
                    <input type="hidden" name="email" value="admin@emolearn.id">
                    <button type="submit" class="w-full py-2 px-2 rounded-lg border border-slate-300 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold">
                        Admin / Riset
                    </button>
                </form>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Password standar seluruh akun demo: <code>password</code></p>
        </div>
    </div>
</div>
@endsection

