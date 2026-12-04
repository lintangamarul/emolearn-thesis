@extends('layouts.guest', ['title' => 'Masuk — EmoLearn'])

@section('content')
<div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
    <!-- Kolom Kiri: Panel Brand SaaS EdTech -->
    <section class="lg:col-span-6 relative overflow-hidden bg-gradient-to-br from-indigo-950 via-indigo-900 to-slate-900 text-white p-8 sm:p-12 lg:p-14 flex flex-col justify-between">
        <!-- Subtle background pattern -->
        <div class="pointer-events-none absolute inset-0 opacity-15"
             style="background-image: radial-gradient(circle at 1px 1px, rgba(255,255,255,0.45) 1px, transparent 0); background-size: 28px 28px;"></div>
        <div class="pointer-events-none absolute -top-24 -right-24 w-72 h-72 rounded-full bg-indigo-500/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-24 w-72 h-72 rounded-full bg-emerald-500/15 blur-3xl"></div>

        <div class="relative z-10 space-y-10">
            <!-- Brand Header -->
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-500 text-white font-extrabold text-base shadow-lg shadow-indigo-950/50 ring-1 ring-white/20">
                    EL
                </span>
                <div>
                    <div class="font-extrabold text-xl tracking-tight leading-none">EmoLearn</div>
                    <div class="text-xs text-indigo-200/90 mt-1">Platform Refleksi & Analitik Emosi Belajar</div>
                </div>
            </div>

            <!-- Hero Copy -->
            <div class="max-w-lg space-y-3">
                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider px-2.5 py-1 rounded-full bg-white/10 text-indigo-100 ring-1 ring-white/15">
                    EdTech Analytics · Explainable AI
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-snug text-white">
                    Pahami kondisi emosional siswa di setiap interaksi pembelajaran digital.
                </h1>
                <p class="text-sm text-indigo-100/80 leading-relaxed">
                    Ubah refleksi belajar siswa menjadi wawasan sentimen, peta emosi, dan rekomendasi perbaikan kelas yang transparan dan mudah ditindaklanjuti.
                </p>
            </div>

            <!-- 3 Poin Manfaat Platform -->
            <div class="space-y-3.5 max-w-lg">
                <div class="flex items-start gap-3.5 rounded-xl bg-white/5 border border-white/10 p-4 backdrop-blur-sm">
                    <span class="shrink-0 w-9 h-9 rounded-lg bg-emerald-500/20 text-emerald-300 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-white">Refleksi Siswa yang Nyaman</h2>
                        <p class="text-xs text-indigo-100/75 mt-0.5 leading-relaxed">
                            Antarmuka sederhana bebas istilah teknis agar siswa SMP dapat bercerita jujur mengenai materi, media, dan kendala belajar.
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-3.5 rounded-xl bg-white/5 border border-white/10 p-4 backdrop-blur-sm">
                    <span class="shrink-0 w-9 h-9 rounded-lg bg-indigo-400/20 text-indigo-200 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-white">Analitik Sentimen & Emosi Real-Time</h2>
                        <p class="text-xs text-indigo-100/75 mt-0.5 leading-relaxed">
                            Memetakan sentimen (Positif, Netral, Negatif) dan 6 kategori emosi belajar lintas media digital dan dimensi interaksi kelas.
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-3.5 rounded-xl bg-white/5 border border-white/10 p-4 backdrop-blur-sm">
                    <span class="shrink-0 w-9 h-9 rounded-lg bg-amber-400/20 text-amber-200 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-white">Bukti Frasa XAI & Rekomendasi Pembelajaran</h2>
                        <p class="text-xs text-indigo-100/75 mt-0.5 leading-relaxed">
                            Menyorot kata kunci pemicu prediksi secara transparan sekaligus menyajikan rekomendasi perbaikan konkret bagi guru.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Identitas Purwarupa Tesis (Elegan di Bagian Bawah) -->
        <div class="relative z-10 mt-10 pt-5 border-t border-white/15 text-[11px] text-indigo-200/75 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <span>Purwarupa Tesis S2 · FTII UNISBANK Semarang (2026)</span>
            <span class="font-mono text-indigo-200/90">Multitask IndoBERT-CNN · XAI</span>
        </div>
    </section>

    <!-- Kolom Kanan: Panel Form Login Aman (Produksi) -->
    <section class="lg:col-span-6 flex items-center justify-center p-6 sm:p-10 lg:p-14 bg-slate-50">
        <div class="w-full max-w-md space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
                <div class="mb-6">
                    <h2 class="text-xl font-bold text-slate-900">Masuk ke Akun Anda</h2>
                    <p class="text-xs text-slate-500 mt-1">Masukkan alamat email dan kata sandi akun sekolah yang telah didaftarkan oleh Administrator.</p>
                </div>

                @if($errors->any())
                    <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-800">
                        <div class="font-semibold mb-1">Gagal masuk:</div>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                               placeholder="nama@sekolah.sch.id"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 transition">
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                        <input id="password" type="password" name="password" required autocomplete="current-password"
                               placeholder="Masukkan kata sandi"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 transition">
                    </div>

                    <div class="flex items-center justify-between pt-0.5">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span>Ingat saya di perangkat ini</span>
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-semibold py-2.5 px-4 rounded-xl text-sm shadow-sm shadow-indigo-600/20 transition">
                        Masuk ke EmoLearn
                    </button>
                </form>

                <!-- Info Bantuan Akses Produksi -->
                <div class="mt-6 pt-5 border-t border-slate-200 text-xs text-slate-500 space-y-2">
                    <div class="flex items-start gap-2.5 rounded-xl bg-slate-50 border border-slate-200/80 p-3.5">
                        <svg class="w-4 h-4 text-indigo-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <div>
                            <div class="font-semibold text-slate-700">Akses Terlindungi Berbasis Peran (RBAC)</div>
                            <p class="mt-0.5 leading-relaxed">
                                Setiap akun Siswa, Guru, dan Admin wajib masuk menggunakan kredensial terverifikasi. Hubungi Administrator jika belum memiliki akun atau perlu reset kata sandi.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
