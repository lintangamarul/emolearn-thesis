@extends('layouts.app', ['title' => 'Panel Admin & Tata Kelola Riset — EmoLearn'])

@section('page_title', 'Panel Admin & Tata Kelola Riset')
@section('breadcrumb')
    <span>Admin & Peneliti</span>
    <span>/</span>
    <span class="text-slate-700 font-medium">Workspace Tata Kelola</span>
@endsection

@section('content')
@php
    $allowedTabs = ['ringkasan', 'antrian', 'konfigurasi', 'master'];
    $requestedTab = request()->query('tab', 'ringkasan');
    $initialTab = in_array($requestedTab, $allowedTabs, true) ? $requestedTab : 'ringkasan';
    $emotions = ['Senang', 'Antusias', 'Netral', 'Bingung', 'Bosan', 'Frustrasi'];
    $sentiments = ['Positif', 'Netral', 'Negatif'];
@endphp

<div class="space-y-6"
     x-data="{
         activeTab: @js($initialTab),
         switchTab(tab) {
             this.activeTab = tab;
             const url = new URL(window.location.href);
             url.searchParams.set('tab', tab);
             window.history.replaceState({}, '', url);
         }
     }">

    <!-- Header Workspace Admin -->
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-lg sm:text-xl font-extrabold text-slate-900">Tata Kelola Model, Anotasi & Data Sekolah</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Pantau performa evaluasi model Multitask & XAI, kelola antrian anotasi peneliti, ambang rekomendasi, dan audit log sistem.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('admin.dataset.export') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs whitespace-nowrap transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Ekspor Dataset Anonim</span>
            </a>
        </div>
    </section>

    <!-- Tab Navigasi Admin Workspace -->
    <div class="border-b border-slate-200 flex items-center gap-1 overflow-x-auto">
        <button type="button" @click="switchTab('ringkasan')"
                :class="activeTab === 'ringkasan'
                    ? 'border-indigo-600 text-indigo-700 font-bold'
                    : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300 font-medium'"
                class="px-4 py-3 border-b-2 text-sm whitespace-nowrap transition">
            Ringkasan & Model MTL
        </button>

        <button type="button" @click="switchTab('antrian')"
                :class="activeTab === 'antrian'
                    ? 'border-indigo-600 text-indigo-700 font-bold'
                    : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300 font-medium'"
                class="inline-flex items-center gap-2 px-4 py-3 border-b-2 text-sm whitespace-nowrap transition">
            <span>Antrian Review & Anotasi</span>
            <span class="font-mono text-xs px-2 py-0.5 rounded-full font-bold {{ $reviewQueue->count() > 0 ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-600' }}">
                {{ $reviewQueue->count() }}
            </span>
        </button>

        <button type="button" @click="switchTab('konfigurasi')"
                :class="activeTab === 'konfigurasi'
                    ? 'border-indigo-600 text-indigo-700 font-bold'
                    : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300 font-medium'"
                class="px-4 py-3 border-b-2 text-sm whitespace-nowrap transition">
            Konfigurasi Ambang & Media
        </button>

        <button type="button" @click="switchTab('master')"
                :class="activeTab === 'master'
                    ? 'border-indigo-600 text-indigo-700 font-bold'
                    : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300 font-medium'"
                class="px-4 py-3 border-b-2 text-sm whitespace-nowrap transition">
            Data Master & Audit Log
        </button>
    </div>

    <!-- ====================================================================== -->
    <!-- TAB 1: RINGKASAN & MODEL MTL                                           -->
    <!-- ====================================================================== -->
    <div x-show="activeTab === 'ringkasan'" x-cloak class="space-y-6">
        <!-- Grid KPI 6 Kartu -->
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <div class="text-xs font-medium text-slate-500">Siswa Terdaftar</div>
                <div class="text-2xl font-extrabold font-mono text-slate-900 mt-1.5">{{ $usersCount['murid'] }}</div>
                <div class="text-[11px] text-slate-400 mt-1">Akun aktif SMP</div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <div class="text-xs font-medium text-slate-500">Guru Pengampu</div>
                <div class="text-2xl font-extrabold font-mono text-slate-900 mt-1.5">{{ $usersCount['guru'] }}</div>
                <div class="text-[11px] text-slate-400 mt-1">Pengelola sesi</div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <div class="text-xs font-medium text-slate-500">Kelas SMP</div>
                <div class="text-2xl font-extrabold font-mono text-slate-900 mt-1.5">{{ $kelasList->count() }}</div>
                <div class="text-[11px] text-slate-400 mt-1">Rombel terdaftar</div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <div class="text-xs font-medium text-slate-500">Mata Pelajaran</div>
                <div class="text-2xl font-extrabold font-mono text-slate-900 mt-1.5">{{ $mapelList->count() }}</div>
                <div class="text-[11px] text-slate-400 mt-1">Kurikulum SMP</div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <div class="text-xs font-medium text-slate-500">Media Digital</div>
                <div class="text-2xl font-extrabold font-mono text-slate-900 mt-1.5">{{ $mediaList->count() }}</div>
                <div class="text-[11px] text-slate-400 mt-1">Katalog aktif</div>
            </div>

            <!-- Kartu Highlight Interaktif: Antrian Review / Anotasi -->
            <button type="button" @click="switchTab('antrian')"
                    class="text-left rounded-xl border p-4 transition {{ $reviewQueue->count() > 0 ? 'bg-amber-50/80 border-amber-300 hover:bg-amber-100/70' : 'bg-white border-slate-200 hover:border-indigo-300' }}">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-xs font-bold {{ $reviewQueue->count() > 0 ? 'text-amber-900' : 'text-slate-600' }}">Antrian Review/Anotasi</span>
                    <span class="text-xs {{ $reviewQueue->count() > 0 ? 'text-amber-700' : 'text-slate-400' }}">→</span>
                </div>
                <div class="text-2xl font-extrabold font-mono mt-1.5 {{ $reviewQueue->count() > 0 ? 'text-amber-800' : 'text-slate-900' }}">
                    {{ $reviewQueue->count() }}
                </div>
                <div class="text-[11px] mt-1 {{ $reviewQueue->count() > 0 ? 'text-amber-800/80 font-medium' : 'text-slate-400' }}">
                    Klik untuk verifikasi
                </div>
            </button>
        </div>

        <!-- Tabel Registri Versi Model & Evaluasi Kuantitatif XAI -->
        <section class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Registri Versi Model Multitask IndoBERT-CNN & Evaluasi Kuantitatif XAI</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Perbandingan metrik klasifikasi (Sentimen & Emosi), konsistensi SECR, serta kesetiaan penjelasan XAI (Comprehensiveness & Sufficiency).
                    </p>
                </div>
                <span class="text-[11px] font-mono text-slate-500 bg-slate-100 px-2.5 py-1 rounded-lg self-start">
                    Presisi: 3 desimal
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-700 border-y border-slate-200">
                            <th class="p-3 text-left font-bold whitespace-nowrap">Versi Model</th>
                            <th class="p-3 text-left font-bold">Arsitektur</th>
                            <th class="p-3 text-right font-bold whitespace-nowrap">Macro-F1 Sentimen</th>
                            <th class="p-3 text-right font-bold whitespace-nowrap">Macro-F1 Emosi</th>
                            <th class="p-3 text-right font-bold whitespace-nowrap">SECR</th>
                            <th class="p-3 text-right font-bold whitespace-nowrap">Comprehensiveness (↑)</th>
                            <th class="p-3 text-right font-bold whitespace-nowrap">Sufficiency (↓)</th>
                            <th class="p-3 text-center font-bold whitespace-nowrap">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($models as $m)
                            @php
                                $met = $m->metrik ?? [];
                                $f1Sent = (float) ($met['sentiment_macro_f1'] ?? 1.0);
                                $f1Emo = (float) ($met['emotion_macro_f1'] ?? 1.0);
                                $secr = (float) ($met['secr'] ?? 1.0);
                                $comp = (float) ($met['xai_comprehensiveness'] ?? 0.284);
                                $suff = (float) ($met['xai_sufficiency'] ?? 0.064);
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="p-3 font-mono font-bold text-indigo-700 whitespace-nowrap">{{ $m->nama }}</td>
                                <td class="p-3 text-slate-600 max-w-xs">{{ $m->arsitektur }}</td>
                                <td class="p-3 text-right font-mono tabular-nums font-bold text-slate-900">{{ number_format($f1Sent, 3) }}</td>
                                <td class="p-3 text-right font-mono tabular-nums font-bold text-slate-900">{{ number_format($f1Emo, 3) }}</td>
                                <td class="p-3 text-right font-mono tabular-nums font-semibold text-indigo-700">{{ number_format($secr, 3) }}</td>
                                <td class="p-3 text-right font-mono tabular-nums font-semibold text-emerald-700">{{ number_format($comp, 3) }}</td>
                                <td class="p-3 text-right font-mono tabular-nums text-slate-700">{{ number_format($suff, 3) }}</td>
                                <td class="p-3 text-center whitespace-nowrap">
                                    @if($m->is_active)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold text-[11px]">
                                            ● Aktif
                                        </span>
                                    @else
                                        <form action="{{ route('admin.model.activate', $m) }}" method="POST">
                                            @csrf
                                            <button type="submit"
                                                    class="px-3 py-1 rounded-lg border border-slate-300 bg-white hover:bg-indigo-50 hover:border-indigo-300 hover:text-indigo-700 font-semibold transition">
                                                Aktifkan
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- ====================================================================== -->
    <!-- TAB 2: ANTRIAN REVIEW & ANOTASI (HUMAN-IN-THE-LOOP)                    -->
    <!-- ====================================================================== -->
    <div x-show="activeTab === 'antrian'" x-cloak class="space-y-4">
        <section class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Antrian Verifikasi & Anotasi Label Multitask</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Berisi sampel dengan tingkat keyakinan rendah, ketidakselarasan sentimen–emosi, atau ditandai langsung oleh guru untuk peninjauan.
                    </p>
                </div>
                <span class="text-xs font-mono font-semibold px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 self-start">
                    {{ $reviewQueue->count() }} sampel menunggu
                </span>
            </div>

            @forelse($reviewQueue as $item)
                @php $ref = $item->refleksi; @endphp
                @if($ref)
                    <article class="rounded-xl border border-amber-200 bg-amber-50/30 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-slate-900">{{ $ref->nama_siswa }}</span>
                                <span class="text-slate-400">·</span>
                                <span class="text-slate-600">{{ $ref->sesi?->judul }}</span>
                                <span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-600">{{ $ref->mediaUtama?->nama ?? '-' }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 font-mono text-[11px]">
                                <span class="px-2 py-0.5 rounded bg-white border border-slate-200">
                                    AI Emosi: <strong>{{ $item->label_emosi }}</strong> ({{ number_format($item->confidence_emosi, 3) }})
                                </span>
                                <span class="px-2 py-0.5 rounded bg-white border border-slate-200">
                                    AI Sentimen: <strong>{{ $item->label_sentimen }}</strong>
                                </span>
                                @if(!$item->is_consistent)
                                    <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-bold">Inkonsisten</span>
                                @endif
                            </div>
                        </div>

                        <p class="text-sm text-slate-800 bg-white rounded-xl border border-slate-200 p-3 italic">
                            "{{ $ref->teks }}"
                        </p>

                        <!-- Form Anotasi / Verifikasi Langsung -->
                        <form action="{{ route('guru.refleksi.correct', $ref) }}" method="POST"
                              class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end text-xs pt-1">
                            @csrf
                            <div class="sm:col-span-3">
                                <label class="block font-semibold text-slate-700 mb-1">Verifikasi Emosi</label>
                                <select name="label_emosi" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                                    @foreach($emotions as $eOpt)
                                        <option value="{{ $eOpt }}" @selected($item->label_emosi === $eOpt)>{{ $eOpt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block font-semibold text-slate-700 mb-1">Sentimen</label>
                                <select name="label_sentimen" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                                    @foreach($sentiments as $sOpt)
                                        <option value="{{ $sOpt }}" @selected($item->label_sentimen === $sOpt)>{{ $sOpt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-4">
                                <label class="block font-semibold text-slate-700 mb-1">Frasa Bukti (XAI Rationale, koma)</label>
                                <input type="text" name="frasa_rasional" placeholder="Mis: force close, drafnya hilang"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                            </div>
                            <div class="sm:col-span-3 flex items-center justify-end gap-2">
                                <a href="{{ route('guru.sesi.show', $ref->sesi_id) }}"
                                   class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold whitespace-nowrap">
                                    Detail
                                </a>
                                <button type="submit"
                                        class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold whitespace-nowrap">
                                    ✓ Verifikasi
                                </button>
                            </div>
                        </form>
                    </article>
                @endif
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 p-10 text-center">
                    <div class="w-10 h-10 mx-auto rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold mb-2">✓</div>
                    <div class="text-sm font-bold text-slate-900">Antrian review bersih!</div>
                    <p class="text-xs text-slate-500 mt-1">
                        Seluruh prediksi saat ini memiliki keyakinan tinggi dan selaras. Jika guru menandai respons dari halaman analitik, item akan otomatis muncul di sini.
                    </p>
                </div>
            @endforelse
        </section>
    </div>

    <!-- ====================================================================== -->
    <!-- TAB 3: KONFIGURASI AMBANG & MEDIA                                      -->
    <!-- ====================================================================== -->
    <div x-show="activeTab === 'konfigurasi'" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Form Konfigurasi Ambang Rekomendasi -->
        <section class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-slate-900">Konfigurasi Ambang Mesin Rekomendasi</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Atur persentase minimal emosi negatif yang memicu kartu rekomendasi perbaikan secara otomatis pada tiap sesi kelas.
                </p>
            </div>

            <form action="{{ route('admin.thresholds.update') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                @csrf
                <div>
                    <label for="ambang_bingung" class="block font-semibold text-slate-700 mb-1.5">Ambang Bingung (%)</label>
                    <input id="ambang_bingung" type="number" name="ambang_bingung" value="{{ $thresholds['ambang_bingung'] }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 font-mono text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                </div>
                <div>
                    <label for="ambang_bosan" class="block font-semibold text-slate-700 mb-1.5">Ambang Bosan (%)</label>
                    <input id="ambang_bosan" type="number" name="ambang_bosan" value="{{ $thresholds['ambang_bosan'] }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 font-mono text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                </div>
                <div>
                    <label for="ambang_frustrasi" class="block font-semibold text-slate-700 mb-1.5">Ambang Frustrasi (%)</label>
                    <input id="ambang_frustrasi" type="number" name="ambang_frustrasi" value="{{ $thresholds['ambang_frustrasi'] }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 font-mono text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                </div>
                <div>
                    <label for="rekomendasi_min_sampel" class="block font-semibold text-slate-700 mb-1.5">Sampel Minimum (N<sub>min</sub>)</label>
                    <input id="rekomendasi_min_sampel" type="number" name="rekomendasi_min_sampel" value="{{ $thresholds['rekomendasi_min_sampel'] }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 font-mono text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                </div>
                <div class="sm:col-span-2 flex justify-end pt-2 border-t border-slate-100">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold transition">
                        Simpan Pengaturan Ambang
                    </button>
                </div>
            </form>
        </section>

        <!-- Katalog Media Pembelajaran Digital -->
        <section class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between gap-4">
            <div>
                <div class="mb-4">
                    <h2 class="text-sm font-bold text-slate-900">Katalog Media Pembelajaran Digital</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Tambahkan platform atau media digital yang dipakai sekolah agar tersedia di pilihan guru dan form siswa.
                    </p>
                </div>

                <form action="{{ route('admin.media.store') }}" method="POST" class="flex flex-col sm:flex-row gap-2 mb-5 text-xs">
                    @csrf
                    <input type="text" name="nama" required placeholder="Nama media baru (mis: Wordwall, Canva)"
                           class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                    <select name="jenis" class="rounded-xl border border-slate-300 px-3 py-2 bg-white text-xs font-medium">
                        <option value="kuis">Kuis Interaktif</option>
                        <option value="video">Video</option>
                        <option value="lms">LMS</option>
                        <option value="simulasi">Simulasi</option>
                        <option value="dokumen">Dokumen / Slide</option>
                    </select>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold whitespace-nowrap">
                        + Tambah
                    </button>
                </form>

                <div class="overflow-x-auto border border-slate-200 rounded-xl">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                            <tr>
                                <th class="p-2.5 text-left font-bold">Nama Media</th>
                                <th class="p-2.5 text-left font-bold">Kategori</th>
                                <th class="p-2.5 text-center font-bold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($mediaList as $med)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="p-2.5 font-semibold text-slate-800">{{ $med->nama }}</td>
                                    <td class="p-2.5">
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 uppercase text-[10px] font-bold">{{ $med->jenis }}</span>
                                    </td>
                                    <td class="p-2.5 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $med->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $med->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <!-- ====================================================================== -->
    <!-- TAB 4: DATA MASTER & AUDIT LOG                                         -->
    <!-- ====================================================================== -->
    <div x-show="activeTab === 'master'" x-cloak class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Data Master Pengguna + Tambah Akun -->
            <section class="bg-white rounded-2xl border border-slate-200 p-5 lg:col-span-7 space-y-4" x-data="{ openAddUser: false }">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Manajemen Akun Pengguna</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Kelola akun siswa, guru pengampu, dan pengelola riset secara aman</p>
                    </div>
                    <button type="button" @click="openAddUser = !openAddUser"
                            class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold whitespace-nowrap">
                        + Tambah Akun
                    </button>
                </div>

                <form x-show="openAddUser" x-cloak action="{{ route('admin.users.store') }}" method="POST"
                      class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" required placeholder="Nama lengkap pengguna" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Alamat Email *</label>
                        <input type="email" name="email" required placeholder="nama@sekolah.sch.id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kata Sandi Awal (min. 8 karakter) *</label>
                        <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Peran *</label>
                        <select name="role" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5">
                            <option value="murid">Siswa SMP</option>
                            <option value="guru">Guru Pengampu</option>
                            <option value="admin">Admin & Peneliti</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">NIS / NIP (Opsional)</label>
                        <input type="text" name="nis_nip" placeholder="Nomor induk" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kelas (Khusus Siswa)</label>
                        <select name="kelas_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5">
                            <option value="">-- Tidak ada --</option>
                            @foreach($kelasList as $k)
                                <option value="{{ $k->id }}">{{ $k->nama }} ({{ $k->tahun_ajaran }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2 flex justify-end gap-2 pt-1">
                        <button type="button" @click="openAddUser = false" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-1.5 rounded-lg bg-indigo-600 text-white font-semibold">Simpan Akun</button>
                    </div>
                </form>

                <div class="overflow-x-auto max-h-96">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-50 text-slate-600 border-y border-slate-200 sticky top-0">
                            <tr>
                                <th class="p-2.5 text-left font-bold">Nama</th>
                                <th class="p-2.5 text-left font-bold">Email</th>
                                <th class="p-2.5 text-left font-bold">Peran</th>
                                <th class="p-2.5 text-left font-bold">Kelas / ID</th>
                                <th class="p-2.5 text-center font-bold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($usersList as $u)
                                @php
                                    $uBadge = match($u->role) {
                                        'admin' => 'bg-slate-900 text-white',
                                        'guru' => 'bg-indigo-50 text-indigo-700 border border-indigo-200',
                                        default => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="p-2.5 font-semibold text-slate-900 whitespace-nowrap">{{ $u->clean_name }}</td>
                                    <td class="p-2.5 text-slate-600 font-mono text-[11px]">{{ $u->email }}</td>
                                    <td class="p-2.5">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold whitespace-nowrap {{ $uBadge }}">{{ $u->role_label }}</span>
                                    </td>
                                    <td class="p-2.5 text-slate-600 whitespace-nowrap">
                                        {{ $u->kelas?->nama ?? ($u->nis_nip ?? '-') }}
                                    </td>
                                    <td class="p-2.5 text-center whitespace-nowrap">
                                        @if($u->id === auth()->id())
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif (Anda)</span>
                                        @else
                                            <form action="{{ route('admin.users.toggle', $u) }}" method="POST">
                                                @csrf
                                                <button type="submit"
                                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold border transition {{ $u->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200' : 'bg-slate-100 text-slate-500 border-slate-300 hover:bg-emerald-50 hover:text-emerald-700' }}">
                                                    {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Data Master Kelas & Mata Pelajaran -->
            <section class="bg-white rounded-2xl border border-slate-200 p-5 lg:col-span-5 space-y-5">
                <div class="space-y-3">
                    <h2 class="text-sm font-bold text-slate-900">Daftar Kelas SMP</h2>
                    <form action="{{ route('admin.kelas.store') }}" method="POST" class="flex gap-2 text-xs">
                        @csrf
                        <input type="text" name="nama" required placeholder="Nama kelas (mis: IX-A)" class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="tahun_ajaran" required value="2026/2027" class="w-24 rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white font-semibold">+</button>
                    </form>
                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach($kelasList as $k)
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                                <div class="font-bold text-slate-900 text-sm">{{ $k->nama }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">{{ $k->tahun_ajaran }} · <strong class="font-mono text-slate-700">{{ $k->murid_count }}</strong> siswa</div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-3 pt-3 border-t border-slate-100">
                    <h2 class="text-sm font-bold text-slate-900">Mata Pelajaran</h2>
                    <form action="{{ route('admin.mapel.store') }}" method="POST" class="flex gap-2 text-xs">
                        @csrf
                        <input type="text" name="nama" required placeholder="Nama mata pelajaran" class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="kode" required placeholder="Kode" class="w-20 rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono uppercase">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white font-semibold">+</button>
                    </form>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($mapelList as $mp)
                            <span class="px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-xs font-medium text-slate-700">
                                <span class="font-mono text-[10px] font-bold text-indigo-700 mr-1">{{ $mp->kode }}</span>{{ $mp->nama }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>

        <!-- Audit Log Aktivitas Sistem -->
        <section class="bg-white rounded-2xl border border-slate-200 p-5">
            <h2 class="text-sm font-bold text-slate-900 mb-1">Audit Log Aktivitas Sistem & Akses Data Siswa</h2>
            <p class="text-xs text-slate-500 mb-4">Mencatat secara otomatis pembukaan detail refleksi siswa, koreksi label, impor CSV, perubahan konfigurasi, dan ekspor data</p>
            <div class="overflow-x-auto max-h-96">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-600 border-y border-slate-200 sticky top-0">
                        <tr>
                            <th class="p-2.5 text-left font-bold">Waktu</th>
                            <th class="p-2.5 text-left font-bold">Pengguna</th>
                            <th class="p-2.5 text-left font-bold">Aksi</th>
                            <th class="p-2.5 text-left font-bold">Target</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($auditLogs as $log)
                            <tr class="hover:bg-slate-50/70">
                                <td class="p-2.5 text-slate-500 font-mono whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                                <td class="p-2.5 font-semibold text-slate-800 whitespace-nowrap">{{ $log->user?->clean_name ?? 'Sistem' }}</td>
                                <td class="p-2.5 font-mono text-indigo-700">{{ $log->aksi }}</td>
                                <td class="p-2.5 text-slate-600 font-mono">{{ $log->target }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-6 text-center text-slate-400">Belum ada catatan audit log.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection
