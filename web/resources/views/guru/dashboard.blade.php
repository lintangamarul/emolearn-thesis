@extends('layouts.app', ['title' => 'Dashboard Analitik Pembelajaran — EmoLearn'])

@section('page_title', 'Dashboard Analitik Pembelajaran')
@section('breadcrumb')
    <span>Guru Pengampu</span>
    <span>/</span>
    <span class="text-slate-700 font-medium">Analitik Kelas</span>
@endsection

@section('content')
@php
    $allowedTabs = ['ringkasan', 'peta-masalah', 'bukti-xai', 'sesi'];
    $requestedTab = request()->query('tab', 'ringkasan');
    $initialTab = in_array($requestedTab, $allowedTabs, true) ? $requestedTab : 'ringkasan';

    $totalPred = max(1, $summary['total_terprediksi']);
    $posCount = $summary['sentiment_counts']['Positif'] ?? 0;
    $netCount = $summary['sentiment_counts']['Netral'] ?? 0;
    $negCount = $summary['sentiment_counts']['Negatif'] ?? 0;

    $cleanDimensiLabels = [
        'konten_materi' => 'Isi & Penjelasan Materi',
        'antarmuka_ui' => 'Tampilan & Menu Antarmuka',
        'sistem_teknis' => 'Kondisi Teknis Aplikasi & Jaringan',
        'metode_interaksi' => 'Cara Kegiatan, Tugas & Diskusi',
        'tidak_spesifik' => 'Tidak Spesifik',
    ];

    $emotionMeta = [
        'Senang' => ['badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'dot' => 'bg-emerald-500'],
        'Antusias' => ['badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200', 'dot' => 'bg-indigo-500'],
        'Netral' => ['badge' => 'bg-slate-100 text-slate-700 border-slate-200', 'dot' => 'bg-slate-400'],
        'Bingung' => ['badge' => 'bg-amber-50 text-amber-800 border-amber-200', 'dot' => 'bg-amber-500'],
        'Bosan' => ['badge' => 'bg-rose-50 text-rose-700 border-rose-200', 'dot' => 'bg-rose-400'],
        'Frustrasi' => ['badge' => 'bg-red-50 text-red-700 border-red-200', 'dot' => 'bg-red-600'],
    ];

    $heatmapCellClass = function (int $val, string $emotion): string {
        if ($val === 0) {
            return 'bg-white text-slate-300';
        }
        $isNeg = in_array($emotion, ['Bingung', 'Bosan', 'Frustrasi'], true);
        if ($emotion === 'Netral') {
            return $val >= 3 ? 'bg-slate-200 text-slate-900 font-bold' : 'bg-slate-100 text-slate-700 font-semibold';
        }
        if ($isNeg) {
            if ($val >= 3) return 'bg-red-100 text-red-900 font-bold';
            if ($val === 2) return 'bg-rose-100/90 text-rose-900 font-bold';
            return 'bg-amber-50 text-amber-900 font-semibold';
        }
        if ($val >= 3) return 'bg-emerald-200/80 text-emerald-950 font-bold';
        if ($val === 2) return 'bg-emerald-100 text-emerald-900 font-bold';
        return 'bg-emerald-50 text-emerald-800 font-semibold';
    };
@endphp

<div class="space-y-6"
     x-data="{
         activeTab: @js($initialTab),
         openNewSession: false,
         responseFilter: 'semua',
         switchTab(tab) {
             this.activeTab = tab;
             const url = new URL(window.location.href);
             url.searchParams.set('tab', tab);
             window.history.replaceState({}, '', url);
             if (tab === 'ringkasan') {
                 this.$nextTick(() => window.renderGuruCharts && window.renderGuruCharts());
             }
         }
     }"
     x-init="$nextTick(() => { if (activeTab === 'ringkasan' && window.renderGuruCharts) window.renderGuruCharts(); })">

    <!-- Toolbar Atas: Judul Ringkas + Filter Sesi Sejajar dengan Aksi Utama -->
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 leading-tight">
                    Pemantauan Sentimen, Emosi & Rekomendasi Kelas
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Pantau pengalaman belajar siswa lintas media digital dan dimensi interaksi untuk menentukan langkah perbaikan yang tepat.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <form method="GET" action="{{ route('guru.dashboard') }}" class="flex items-center">
                    <input type="hidden" name="tab" :value="activeTab">
                    <label for="filter-sesi-guru" class="sr-only">Pilih Sesi Refleksi</label>
                    <select id="filter-sesi-guru" name="sesi_id" onchange="this.form.submit()"
                            class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 max-w-[260px]">
                        <option value="">Semua Sesi Refleksi ({{ $sesiList->count() }})</option>
                        @foreach($sesiList as $s)
                            <option value="{{ $s->id }}" @selected((string)$selectedSesiId === (string)$s->id)>
                                {{ $s->judul }} ({{ $s->kelas?->nama }} · {{ $s->refleksi_count }})
                            </option>
                        @endforeach
                    </select>
                </form>

                <a href="{{ route('guru.import.form') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold whitespace-nowrap transition">
                    <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    <span>Impor CSV</span>
                </a>

                <button type="button" @click="openNewSession = !openNewSession"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs whitespace-nowrap transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Buat Sesi Refleksi</span>
                </button>
            </div>
        </div>
    </section>

    <!-- Panel Form Buat Sesi Refleksi Baru (Collapsible) -->
    <section x-show="openNewSession" x-cloak x-transition
             class="bg-white rounded-2xl border border-indigo-200 p-6 shadow-sm">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Buat Sesi Refleksi Pembelajaran Baru</h2>
                <p class="text-xs text-slate-500 mt-0.5">Tentukan kelas, mata pelajaran, dan daftar media digital yang digunakan pada pertemuan ini.</p>
            </div>
            <button type="button" @click="openNewSession = false" class="text-slate-400 hover:text-slate-700 text-sm font-bold p-1">✕</button>
        </div>

        <form action="{{ route('guru.sesi.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Judul Sesi Refleksi <span class="text-rose-600">*</span></label>
                <input type="text" name="judul" required placeholder="Mis: Pertemuan 5 — Sistem Persamaan Linear"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs sm:text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Topik / Sub-materi</label>
                <input type="text" name="topik" placeholder="Mis: Latihan soal interaktif dengan Quizizz"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs sm:text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kelas <span class="text-rose-600">*</span></label>
                <select name="kelas_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs sm:text-sm">
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id }}">{{ $k->nama }} ({{ $k->tahun_ajaran }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Mata Pelajaran <span class="text-rose-600">*</span></label>
                <select name="mapel_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs sm:text-sm">
                    @foreach($mapelList as $m)
                        <option value="{{ $m->id }}">{{ $m->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-2">Pilihan Media Digital untuk Siswa</label>
                <div class="flex flex-wrap gap-2">
                    @foreach($mediaList as $med)
                        <label class="inline-flex items-center gap-2 text-xs bg-slate-50 hover:bg-indigo-50/50 px-3 py-2 rounded-xl border border-slate-200 cursor-pointer">
                            <input type="checkbox" name="media_ids[]" value="{{ $med->id }}" checked class="rounded text-indigo-600 focus:ring-indigo-500">
                            <span class="font-medium text-slate-700">{{ $med->nama }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="md:col-span-2 flex justify-end gap-2 pt-2">
                <button type="button" @click="openNewSession = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                    Simpan & Buka Sesi
                </button>
            </div>
        </form>
    </section>

    <!-- Tab Navigasi Analitik Guru -->
    <div class="border-b border-slate-200 flex items-center gap-1 overflow-x-auto">
        <button type="button" @click="switchTab('ringkasan')"
                :class="activeTab === 'ringkasan'
                    ? 'border-indigo-600 text-indigo-700 font-bold'
                    : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300 font-medium'"
                class="px-4 py-3 border-b-2 text-sm whitespace-nowrap transition">
            Ringkasan & Rekomendasi
        </button>

        <button type="button" @click="switchTab('peta-masalah')"
                :class="activeTab === 'peta-masalah'
                    ? 'border-indigo-600 text-indigo-700 font-bold'
                    : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300 font-medium'"
                class="px-4 py-3 border-b-2 text-sm whitespace-nowrap transition">
            Peta Masalah (Dimensi & Media)
        </button>

        <button type="button" @click="switchTab('bukti-xai')"
                :class="activeTab === 'bukti-xai'
                    ? 'border-indigo-600 text-indigo-700 font-bold'
                    : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300 font-medium'"
                class="inline-flex items-center gap-2 px-4 py-3 border-b-2 text-sm whitespace-nowrap transition">
            <span>Bukti XAI & Respons Siswa</span>
            <span class="text-xs px-2 py-0.5 rounded-full font-semibold"
                  :class="activeTab === 'bukti-xai' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-600'">
                {{ $refleksis->count() }}
            </span>
        </button>

        <button type="button" @click="switchTab('sesi')"
                :class="activeTab === 'sesi'
                    ? 'border-indigo-600 text-indigo-700 font-bold'
                    : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300 font-medium'"
                class="inline-flex items-center gap-2 px-4 py-3 border-b-2 text-sm whitespace-nowrap transition">
            <span>Sesi Refleksi</span>
            <span class="text-xs px-2 py-0.5 rounded-full font-semibold"
                  :class="activeTab === 'sesi' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-600'">
                {{ $sesiList->count() }}
            </span>
        </button>
    </div>

    <!-- ====================================================================== -->
    <!-- TAB 1: RINGKASAN & REKOMENDASI                                         -->
    <!-- ====================================================================== -->
    <div x-show="activeTab === 'ringkasan'" x-cloak class="space-y-6">
        <!-- Grid KPI 5 Kartu Proporsional -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col justify-between">
                <div class="text-xs font-semibold text-slate-500">Total Refleksi Siswa</div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-extrabold text-slate-900 font-mono">{{ $summary['total_refleksi'] }}</span>
                    <span class="text-xs text-slate-500">respons</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1.5">{{ $summary['total_terprediksi'] }} sudah dianalisis otomatis</div>
            </div>

            <div class="bg-white rounded-xl border border-emerald-200 p-4 flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-emerald-700">Sentimen Positif</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                </div>
                <div class="mt-2 text-2xl font-extrabold text-emerald-700 font-mono">
                    {{ number_format(($posCount / $totalPred) * 100, 1) }}%
                </div>
                <div class="text-[11px] text-slate-500 mt-1.5">{{ $posCount }} siswa (Senang & Antusias)</div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-600">Sentimen Netral</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
                </div>
                <div class="mt-2 text-2xl font-extrabold text-slate-800 font-mono">
                    {{ number_format(($netCount / $totalPred) * 100, 1) }}%
                </div>
                <div class="text-[11px] text-slate-500 mt-1.5">{{ $netCount }} siswa (pengalaman datar)</div>
            </div>

            <div class="bg-white rounded-xl border border-rose-200 p-4 flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-rose-700">Sentimen Negatif</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                </div>
                <div class="mt-2 text-2xl font-extrabold text-rose-700 font-mono">
                    {{ number_format(($negCount / $totalPred) * 100, 1) }}%
                </div>
                <div class="text-[11px] text-slate-500 mt-1.5">{{ $negCount }} siswa (Bingung, Bosan, Frustrasi)</div>
            </div>

            <div class="bg-white rounded-xl border border-indigo-200 p-4 flex flex-col justify-between relative" x-data="{ tip: false }">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-xs font-semibold text-indigo-700">Keselarasan Sentimen & Emosi</span>
                    <button type="button" @click="tip = !tip" @mouseenter="tip = true" @mouseleave="tip = false"
                            class="w-4 h-4 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-bold flex items-center justify-center shrink-0"
                            aria-label="Penjelasan metrik keselarasan">?</button>
                </div>
                <div class="mt-2 text-2xl font-extrabold text-indigo-700 font-mono">
                    {{ number_format($summary['secr_percentage'], 1) }}%
                </div>
                <div class="text-[11px] text-slate-500 mt-1.5">Indikator konsistensi klasifikasi AI</div>

                <!-- Tooltip Penjelasan SECR -->
                <div x-show="tip" x-cloak
                     class="absolute right-0 top-10 z-20 w-64 rounded-xl bg-slate-900 text-white p-3 text-[11px] shadow-lg leading-relaxed">
                    <div class="font-bold text-indigo-200 mb-0.5">Konsistensi Multitask (SECR)</div>
                    Mengukur persentase refleksi yang polaritas sentimennya (Positif/Netral/Negatif) selaras dengan kategori emosi belajarnya.
                </div>
            </div>
        </div>

        <!-- 2 Grafik Utama Berdampingan -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 lg:col-span-5 flex flex-col">
                <div class="mb-4">
                    <h2 class="text-sm font-bold text-slate-900">Sebaran Sentimen Kelas</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Ringkasan umum kenyamanan pengalaman belajar siswa</p>
                </div>
                <div class="h-64 relative flex-1 flex items-center justify-center">
                    <canvas id="sentimentChart"></canvas>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 lg:col-span-7 flex flex-col relative" x-data="{ pekrunTip: false }">
                <div class="flex items-start justify-between gap-2 mb-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Peta Emosi Belajar Siswa (6 Kategori)</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Gradasi emosi siswa untuk mengenali titik antusiasme maupun hambatan belajar</p>
                    </div>
                    <button type="button" @click="pekrunTip = !pekrunTip" @mouseenter="pekrunTip = true" @mouseleave="pekrunTip = false"
                            class="w-5 h-5 rounded-full bg-slate-100 text-slate-600 hover:bg-indigo-100 hover:text-indigo-700 text-[11px] font-bold flex items-center justify-center shrink-0"
                            aria-label="Info kerangka emosi belajar">?</button>
                </div>
                <div x-show="pekrunTip" x-cloak
                     class="absolute right-5 top-14 z-20 w-72 rounded-xl bg-slate-900 text-white p-3 text-[11px] shadow-lg leading-relaxed">
                    <div class="font-bold text-indigo-200 mb-0.5">Kerangka Control-Value Theory (Pekrun, 2006)</div>
                    Mengelompokkan emosi akademik menjadi emosi positif aktif (Senang, Antusias), Netral, serta emosi negatif penghambat belajar (Bingung, Bosan, Frustrasi).
                </div>
                <div class="h-64 relative flex-1">
                    <canvas id="emotionChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Rekomendasi Perbaikan Pembelajaran (Actionable Cards) -->
        <section class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Rekomendasi Perbaikan Pembelajaran</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Saran tindak lanjut otomatis berdasarkan pola emosi kelas, dimensi interaksi bermasalah, dan kutipan bukti kata kunci siswa.
                    </p>
                </div>
                <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-lg self-start">
                    {{ $rekomendasis->count() }} rekomendasi aktif
                </span>
            </div>

            @if($rekomendasis->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500">
                    Belum ada rekomendasi yang terpicu untuk filter sesi saat ini.
                </div>
            @else
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    @foreach($rekomendasis as $rek)
                        @php
                            $prioConfig = match($rek->severity) {
                                'tinggi' => [
                                    'border' => 'border-red-200 bg-red-50/40',
                                    'pill' => 'bg-red-600 text-white',
                                    'label' => 'Prioritas Tinggi',
                                ],
                                'sedang' => [
                                    'border' => 'border-amber-200 bg-amber-50/40',
                                    'pill' => 'bg-amber-500 text-white',
                                    'label' => 'Perlu Perhatian',
                                ],
                                default => [
                                    'border' => 'border-emerald-200 bg-emerald-50/40',
                                    'pill' => 'bg-emerald-600 text-white',
                                    'label' => 'Praktik Baik',
                                ],
                            };
                            $phrases = $rek->bukti_xai['trigger_phrases'] ?? [];
                            $cleanTipe = preg_replace('/\s*\(Learner[^)]*\)/i', '', (string) $rek->tipe) ?? $rek->tipe;
                        @endphp
                        <article class="rounded-xl border p-4 {{ $prioConfig['border'] }} flex flex-col justify-between gap-3">
                            <div class="space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full {{ $prioConfig['pill'] }}">
                                        {{ $prioConfig['label'] }}
                                    </span>
                                    <span class="text-[11px] font-semibold text-slate-600 bg-white px-2 py-0.5 rounded-md border border-slate-200">
                                        Untuk: {{ ucfirst($rek->tujuan) }}
                                    </span>
                                </div>

                                <h3 class="text-sm font-bold text-slate-900">{{ $cleanTipe }}</h3>
                                <p class="text-xs text-slate-700 leading-relaxed">{{ $rek->pesan }}</p>

                                @if(!empty($phrases))
                                    <div class="pt-1">
                                        <div class="text-[11px] font-semibold text-slate-500 mb-1">Bukti kata/frasa siswa:</div>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($phrases as $ph)
                                                <span class="text-[11px] bg-white px-2 py-0.5 rounded-md border border-slate-200 font-mono text-slate-800">"{{ $ph }}"</span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <div class="pt-3 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span class="text-slate-600 truncate">
                                    Sesi: <strong class="text-slate-800">{{ $rek->sesi?->judul }}</strong>
                                </span>
                                @if($rek->status !== 'ditindaklanjuti')
                                    <form action="{{ route('guru.rekomendasi.status', $rek) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="status" value="ditindaklanjuti">
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-800 text-xs font-semibold border border-slate-300 transition">
                                            ✓ Tandai Ditindaklanjuti
                                        </button>
                                    </form>
                                @else
                                    <span class="inline-flex items-center gap-1 text-emerald-700 font-bold">✓ Sudah Ditindaklanjuti</span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- Ringkasan Cepat: Siswa Perlu Pendampingan -->
        @if(!empty($summary['students_needing_attention']))
            <section class="bg-white rounded-2xl border border-slate-200 p-5">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Siswa yang Perlu Perhatian Segera</h2>
                        <p class="text-xs text-slate-500">Menampilkan respons dengan indikasi Frustrasi, Bingung, atau Bosan</p>
                    </div>
                    <button type="button" @click="switchTab('bukti-xai')" class="text-xs font-semibold text-indigo-600 hover:underline">
                        Lihat semua respons & bukti XAI →
                    </button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach(array_slice($summary['students_needing_attention'], 0, 4) as $att)
                        @php $emStyle = $emotionMeta[$att['label_emosi']]['badge'] ?? 'bg-rose-50 text-rose-800 border-rose-200'; @endphp
                        <div class="rounded-xl border border-slate-200 p-3.5 hover:border-rose-300 transition">
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <div class="text-xs font-bold text-slate-900">{{ $att['nama_siswa'] }} <span class="font-normal text-slate-500">· {{ $att['kelas'] }} · {{ $att['media'] }}</span></div>
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded-md border {{ $emStyle }}">
                                    {{ $att['label_emosi'] }} ({{ round($att['confidence_emosi'] * 100) }}%)
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 italic line-clamp-2">"{{ $att['teks'] }}"</p>
                            <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                <div class="flex flex-wrap gap-1">
                                    @foreach(array_slice($att['trigger_phrases'], 0, 2) as $tp)
                                        <span class="bg-slate-100 text-slate-700 px-1.5 py-0.5 rounded font-mono">"{{ $tp }}"</span>
                                    @endforeach
                                </div>
                                <a href="{{ route('guru.sesi.show', $att['sesi_id']) }}" class="text-indigo-600 font-semibold hover:underline">Detail sesi →</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <!-- ====================================================================== -->
    <!-- TAB 2: PETA MASALAH (DIMENSI INTERAKSI & MEDIA)                        -->
    <!-- ====================================================================== -->
    <div x-show="activeTab === 'peta-masalah'" x-cloak class="space-y-6">
        <!-- Panduan Membaca Heatmap & Legenda Warna -->
        <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3 text-xs">
            <div class="text-slate-600 leading-relaxed">
                <strong class="text-slate-900">Cara membaca peta masalah:</strong>
                Angka menunjukkan jumlah siswa pada persilangan dimensi/media dan kategori emosi. Sel berwarna <strong>merah/kuning pekat</strong> menandakan area hambatan yang paling mendesak diperbaiki.
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md border border-slate-200 bg-white text-slate-400">0 Kosong</span>
                <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md border border-emerald-200 bg-emerald-100 text-emerald-900 font-semibold">Emosi Positif</span>
                <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md border border-amber-200 bg-amber-50 text-amber-900 font-semibold">Hambatan Ringan</span>
                <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md border border-red-200 bg-red-100 text-red-900 font-bold">Hambatan Tinggi</span>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <!-- Heatmap 1: 4 Dimensi Interaksi x Emosi -->
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="text-sm font-bold text-slate-900">4 Dimensi Interaksi Pembelajaran × Emosi</h2>
                <p class="text-xs text-slate-500 mt-0.5 mb-4">Menemukan apakah kendala berasal dari materi, antarmuka, teknis, atau metode kegiatan</p>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-700">
                                <th class="p-2.5 text-left border border-slate-200 font-bold">Dimensi Interaksi</th>
                                @foreach(['Senang', 'Antusias', 'Netral', 'Bingung', 'Bosan', 'Frustrasi'] as $e)
                                    <th class="p-2.5 text-center border border-slate-200 font-bold">{{ $e }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($summary['dimension_emotion_matrix'] as $dimKey => $counts)
                                <tr>
                                    <td class="p-2.5 border border-slate-200 font-semibold text-slate-800 whitespace-nowrap">
                                        {{ $cleanDimensiLabels[$dimKey] ?? $dimKey }}
                                    </td>
                                    @foreach(['Senang', 'Antusias', 'Netral', 'Bingung', 'Bosan', 'Frustrasi'] as $e)
                                        @php $val = $counts[$e] ?? 0; @endphp
                                        <td class="p-2.5 text-center border border-slate-200 font-mono {{ $heatmapCellClass($val, $e) }}">
                                            {{ $val }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Heatmap 2: Media Digital x Emosi -->
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="text-sm font-bold text-slate-900">Media Pembelajaran Digital × Emosi</h2>
                <p class="text-xs text-slate-500 mt-0.5 mb-4">Membandingkan kenyamanan siswa saat menggunakan setiap media digital di kelas</p>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-700">
                                <th class="p-2.5 text-left border border-slate-200 font-bold">Media Digital</th>
                                @foreach(['Senang', 'Antusias', 'Netral', 'Bingung', 'Bosan', 'Frustrasi'] as $e)
                                    <th class="p-2.5 text-center border border-slate-200 font-bold">{{ $e }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($summary['media_emotion_matrix'] as $mediaName => $counts)
                                <tr>
                                    <td class="p-2.5 border border-slate-200 font-semibold text-slate-800 whitespace-nowrap">{{ $mediaName }}</td>
                                    @foreach(['Senang', 'Antusias', 'Netral', 'Bingung', 'Bosan', 'Frustrasi'] as $e)
                                        @php $val = $counts[$e] ?? 0; @endphp
                                        <td class="p-2.5 text-center border border-slate-200 font-mono {{ $heatmapCellClass($val, $e) }}">
                                            {{ $val }}
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-6 text-center text-slate-400">Belum ada data media yang tercatat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- ====================================================================== -->
    <!-- TAB 3: BUKTI XAI & RESPONS SISWA                                       -->
    <!-- ====================================================================== -->
    <div x-show="activeTab === 'bukti-xai'" x-cloak class="space-y-6">
        <!-- Panel Frasa Pemicu Utama per Kategori Emosi -->
        <section class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-slate-900">Frasa Pemicu Utama per Kategori Emosi (Explainable AI)</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Kata dan frasa lokal paling berpengaruh hasil ekstraksi Multi-Kernel 1D-CNN (k ∈ {2, 3, 4}) dan atribusi gradien pada catatan siswa.
                </p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach(['Frustrasi', 'Bingung', 'Bosan', 'Antusias', 'Senang', 'Netral'] as $emo)
                    @php $meta = $emotionMeta[$emo]; @endphp
                    <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/50">
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="inline-flex items-center gap-2 text-xs font-bold text-slate-900">
                                <span class="w-2.5 h-2.5 rounded-full {{ $meta['dot'] }}"></span>
                                <span>{{ $emo }}</span>
                            </span>
                            <span class="text-[11px] font-mono text-slate-500">{{ $summary['emotion_counts'][$emo] ?? 0 }} respons</span>
                        </div>
                        @php $phrases = $summary['top_xai_by_emotion'][$emo] ?? []; @endphp
                        @if(empty($phrases))
                            <p class="text-xs text-slate-400 italic">Belum ada frasa pemicu pada kategori ini.</p>
                        @else
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($phrases as $item)
                                    <span class="inline-flex items-center gap-1 text-xs bg-white border border-slate-200 rounded-lg px-2.5 py-1 text-slate-800 max-w-full">
                                        <span class="font-mono break-words">"{{ $item['text'] }}"</span>
                                        <span class="text-[11px] font-bold text-indigo-600 shrink-0">×{{ $item['count'] }}</span>
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Daftar Respons Siswa Lengkap dengan Highlight XAI & Tombol Flag Review -->
        <section class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Daftar Respons Siswa & Sorotan Kata Kunci XAI</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Arahkan kursor pada kata yang disorot untuk melihat skor kontribusinya. Jika prediksi AI terasa kurang tepat, klik <strong>Tandai untuk Review/Anotasi</strong> agar ditinjau Admin/Peneliti.
                    </p>
                </div>
                <div class="flex items-center gap-1.5 text-xs">
                    <button type="button" @click="responseFilter = 'semua'"
                            :class="responseFilter === 'semua' ? 'bg-indigo-600 text-white font-semibold' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="px-3 py-1.5 rounded-lg transition">Semua</button>
                    <button type="button" @click="responseFilter = 'Negatif'"
                            :class="responseFilter === 'Negatif' ? 'bg-rose-600 text-white font-semibold' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="px-3 py-1.5 rounded-lg transition">Negatif</button>
                    <button type="button" @click="responseFilter = 'Positif'"
                            :class="responseFilter === 'Positif' ? 'bg-emerald-600 text-white font-semibold' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="px-3 py-1.5 rounded-lg transition">Positif</button>
                </div>
            </div>

            <div class="space-y-3">
                @forelse($refleksis as $r)
                    @php
                        $pred = $r->prediksi;
                        $emo = $pred?->label_emosi ?? 'Netral';
                        $sent = $pred?->label_sentimen ?? 'Netral';
                        $isNeg = in_array($emo, ['Bingung', 'Bosan', 'Frustrasi'], true);
                        $tokens = $pred?->xai_token_attributions ?? [];
                        $emBadge = $emotionMeta[$emo]['badge'] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                    @endphp
                    <article x-show="responseFilter === 'semua' || responseFilter === @js($sent)"
                             x-data="{ mode: 'emotion', tokens: @js($tokens), isNeg: @js($isNeg) }"
                             class="rounded-xl border {{ $pred?->needs_review ? 'border-amber-300 bg-amber-50/20' : 'border-slate-200 bg-white' }} p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-slate-900">{{ $r->nama_siswa }}</span>
                                <span class="text-slate-400">·</span>
                                <span class="text-slate-600">{{ $r->sesi?->judul }}</span>
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-medium">{{ $r->mediaUtama?->nama ?? '-' }}</span>
                                <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                    {{ $cleanDimensiLabels[$r->dimensi_interaksi] ?? $r->dimensi_interaksi }}
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-md border font-semibold {{ $sent === 'Positif' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($sent === 'Negatif' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-slate-100 text-slate-700 border-slate-200') }}">
                                    {{ $sent }} ({{ round(($pred?->confidence_sentimen ?? 0) * 100) }}%)
                                </span>
                                <span class="px-2.5 py-0.5 rounded-md border font-bold {{ $emBadge }}">
                                    {{ $emo }} ({{ round(($pred?->confidence_emosi ?? 0) * 100) }}%)
                                </span>
                                @if($pred?->needs_review)
                                    <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-900 font-bold">Dalam Antrian Review</span>
                                @endif
                            </div>
                        </div>

                        <!-- Highlight Kata Kunci XAI -->
                        <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2 text-[11px]">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-semibold text-slate-500">Sorotan kata kunci:</span>
                                    <button type="button" @click="mode = 'emotion'"
                                            :class="mode === 'emotion' ? 'bg-indigo-600 text-white font-semibold' : 'bg-white text-slate-600 border border-slate-300'"
                                            class="px-2 py-0.5 rounded-md transition">Emosi</button>
                                    <button type="button" @click="mode = 'sentiment'"
                                            :class="mode === 'sentiment' ? 'bg-indigo-600 text-white font-semibold' : 'bg-white text-slate-600 border border-slate-300'"
                                            class="px-2 py-0.5 rounded-md transition">Sentimen</button>
                                </div>
                                <span class="text-slate-400">Paham {{ $r->skala_paham }}/5 · Nyaman {{ $r->skala_nyaman }}/5</span>
                            </div>

                            @if(!empty($tokens))
                                <div class="leading-7 text-sm text-slate-800">
                                    <template x-for="(tok, idx) in tokens" :key="idx">
                                        <span class="inline-block px-1 py-0.5 mr-1 mb-0.5 rounded transition"
                                              :style="{
                                                  backgroundColor: isNeg
                                                      ? `rgba(244, 63, 94, ${Math.max(0.04, (mode === 'emotion' ? tok.emotion_score : tok.sentiment_score) * 0.45)})`
                                                      : `rgba(16, 185, 129, ${Math.max(0.04, (mode === 'emotion' ? tok.emotion_score : tok.sentiment_score) * 0.45)})`,
                                                  fontWeight: (mode === 'emotion' ? tok.emotion_score : tok.sentiment_score) > 0.45 ? '700' : '400'
                                              }"
                                              :title="'Skor kontribusi: ' + (mode === 'emotion' ? tok.emotion_score : tok.sentiment_score)"
                                              x-text="tok.word"></span>
                                    </template>
                                </div>
                            @else
                                <p class="text-sm text-slate-700">{{ $r->teks }}</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs">
                            <form action="{{ route('guru.refleksi.flag', $r) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-semibold transition {{ $pred?->needs_review ? 'border-amber-300 bg-amber-100 text-amber-900 hover:bg-amber-200' : 'border-slate-300 bg-white text-slate-700 hover:bg-amber-50 hover:border-amber-300 hover:text-amber-900' }}">
                                    <span>⚑</span>
                                    <span>{{ $pred?->needs_review ? 'Batalkan Tanda Review' : 'Tandai untuk Review/Anotasi' }}</span>
                                </button>
                            </form>

                            <a href="{{ route('guru.sesi.show', $r->sesi_id) }}"
                               class="text-indigo-600 hover:text-indigo-800 font-semibold">
                                Buka Inspektor Detail & Koreksi →
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-xs text-slate-500">
                        Belum ada respons siswa yang masuk.
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    <!-- ====================================================================== -->
    <!-- TAB 4: DAFTAR SESI REFLEKSI                                            -->
    <!-- ====================================================================== -->
    <div x-show="activeTab === 'sesi'" x-cloak class="space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="p-5 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Daftar Sesi Refleksi Kelas</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola sesi pembelajaran aktif, buka inspektor XAI per sesi, atau ekspor laporan CSV.</p>
                </div>
                <button type="button" @click="openNewSession = true"
                        class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                    + Sesi Baru
                </button>
            </div>

            <div class="divide-y divide-slate-200">
                @forelse($sesiList as $s)
                    <div class="p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 hover:bg-slate-50/70 transition">
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    {{ $s->mapel?->nama }}
                                </span>
                                <span class="text-xs font-medium text-slate-600">Kelas {{ $s->kelas?->nama }}</span>
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $s->status === 'dibuka' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                    {{ $s->status === 'dibuka' ? 'Aktif / Dibuka' : 'Ditutup' }}
                                </span>
                            </div>
                            <h3 class="text-sm font-bold text-slate-900">{{ $s->judul }}</h3>
                            @if($s->topik)
                                <p class="text-xs text-slate-500">Topik: {{ $s->topik }}</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <span class="text-xs font-mono font-semibold text-slate-600 bg-slate-100 px-2.5 py-1.5 rounded-lg">
                                {{ $s->refleksi_count }} respons
                            </span>
                            <a href="{{ route('guru.sesi.export', $s) }}"
                               class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                                CSV
                            </a>
                            <form action="{{ route('guru.sesi.toggle', $s) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                                    {{ $s->status === 'dibuka' ? 'Tutup' : 'Buka' }}
                                </button>
                            </form>
                            <a href="{{ route('guru.sesi.show', $s) }}"
                               class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                                Inspeksi XAI →
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-slate-500">Belum ada sesi refleksi yang dibuat.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    let sentimentChartInstance = null;
    let emotionChartInstance = null;

    window.renderGuruCharts = function () {
        const sentCanvas = document.getElementById('sentimentChart');
        const emoCanvas = document.getElementById('emotionChart');
        if (!sentCanvas || !emoCanvas || typeof Chart === 'undefined') return;

        if (sentimentChartInstance) sentimentChartInstance.destroy();
        if (emotionChartInstance) emotionChartInstance.destroy();

        const sentData = @json(array_values($summary['sentiment_counts']));
        const sentLabels = @json(array_keys($summary['sentiment_counts']));
        sentimentChartInstance = new Chart(sentCanvas, {
            type: 'doughnut',
            data: {
                labels: sentLabels,
                datasets: [{
                    data: sentData,
                    backgroundColor: ['#10b981', '#94a3b8', '#ef4444'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { usePointStyle: true, padding: 16, font: { family: 'Plus Jakarta Sans', size: 12 } }
                    }
                }
            }
        });

        const emoData = @json(array_values($summary['emotion_counts']));
        const emoLabels = @json(array_keys($summary['emotion_counts']));
        emotionChartInstance = new Chart(emoCanvas, {
            type: 'bar',
            data: {
                labels: emoLabels,
                datasets: [{
                    label: 'Jumlah Siswa',
                    data: emoData,
                    backgroundColor: ['#10b981', '#4f46e5', '#94a3b8', '#f59e0b', '#fb7185', '#dc2626'],
                    borderRadius: 8,
                    maxBarThickness: 44
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0, font: { family: 'JetBrains Mono', size: 11 } }, grid: { color: '#f1f5f9' } },
                    x: { ticks: { font: { family: 'Plus Jakarta Sans', size: 12, weight: '600' } }, grid: { display: false } }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: { padding: 10, cornerRadius: 8 }
                }
            }
        });
    };
})();
</script>
@endsection
