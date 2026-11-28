@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ openNewSession: false }">
    <!-- Top Header & Filter -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-lg font-bold text-slate-900">Dashboard Analitik Multitask Sentimen-Emosi & Explainable AI (XAI)</h1>
                @if($activeModel)
                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Model: {{ $activeModel->nama }}
                    </span>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Pemetaan simultan <strong>Sentimen (3 Kelas)</strong> & <strong>Emosi Belajar (6 Kelas)</strong> pada <strong>4 Dimensi Interaksi Pembelajaran Digital</strong> beserta ekstraksi frasa pemicu XAI.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('guru.dashboard') }}" class="flex items-center gap-2">
                <select name="sesi_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                    <option value="">Semua Sesi Refleksi</option>
                    @foreach($sesiList as $s)
                        <option value="{{ $s->id }}" @selected((string)$selectedSesiId === (string)$s->id)>
                            {{ $s->judul }} ({{ $s->kelas?->nama }} - {{ $s->refleksi_count }} respons)
                        </option>
                    @endforeach
                </select>
            </form>

            <a href="{{ route('guru.import.form') }}" class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold">
                + Impor CSV Google Forms
            </a>

            <button @click="openNewSession = !openNewSession" type="button" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                + Buat Sesi Refleksi
            </button>
        </div>
    </div>

    <!-- Form Buat Sesi Refleksi Baru (Collapsible) -->
    <div x-show="openNewSession" x-cloak class="bg-white rounded-xl border border-indigo-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-800 mb-3">Buat Sesi Refleksi Interaksi Pembelajaran Baru</h2>
        <form action="{{ route('guru.sesi.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Judul Sesi Refleksi *</label>
                <input type="text" name="judul" required placeholder="Mis: Pertemuan 4 — Sistem Persamaan Linear" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Topik / Sub-materi</label>
                <input type="text" name="topik" placeholder="Mis: Eliminasi & Substitusi dengan Simulasi Digital" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kelas *</label>
                <select name="kelas_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id }}">{{ $k->nama }} ({{ $k->tahun_ajaran }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Mata Pelajaran *</label>
                <select name="mapel_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    @foreach($mapelList as $m)
                        <option value="{{ $m->id }}">{{ $m->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Opsi Media Pembelajaran Digital yang Ditawarkan ke Siswa (Q13 Dinamis)</label>
                <div class="flex flex-wrap gap-3 mt-1">
                    @foreach($mediaList as $med)
                        <label class="inline-flex items-center gap-1.5 text-xs bg-slate-50 px-2.5 py-1.5 rounded border border-slate-200">
                            <input type="checkbox" name="media_ids[]" value="{{ $med->id }}" checked class="text-indigo-600">
                            <span>{{ $med->nama }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="md:col-span-2 flex justify-end gap-2">
                <button type="button" @click="openNewSession = false" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs">Batal</button>
                <button type="submit" class="px-4 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold">Simpan & Buka Sesi</button>
            </div>
        </form>
    </div>

    <!-- KPI Cards Multitask & XAI -->
    @php
        $totalPred = max(1, $summary['total_terprediksi']);
        $posCount = $summary['sentiment_counts']['Positif'] ?? 0;
        $netCount = $summary['sentiment_counts']['Netral'] ?? 0;
        $negCount = $summary['sentiment_counts']['Negatif'] ?? 0;
    @endphp
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Refleksi Siswa</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $summary['total_refleksi'] }}</div>
            <div class="text-[11px] text-slate-400 mt-1">{{ $summary['total_terprediksi'] }} teranalisis MTL + XAI</div>
        </div>

        <div class="bg-white rounded-xl border border-emerald-200 p-4">
            <div class="text-xs text-emerald-700 font-medium">Sentimen Positif (Head 1)</div>
            <div class="text-2xl font-bold text-emerald-700 mt-1">{{ round(($posCount / $totalPred) * 100, 1) }}%</div>
            <div class="text-[11px] text-slate-500 mt-1">{{ $posCount }} siswa (Senang & Antusias)</div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-600 font-medium">Sentimen Netral (Head 1)</div>
            <div class="text-2xl font-bold text-slate-800 mt-1">{{ round(($netCount / $totalPred) * 100, 1) }}%</div>
            <div class="text-[11px] text-slate-500 mt-1">{{ $netCount }} siswa</div>
        </div>

        <div class="bg-white rounded-xl border border-rose-200 p-4">
            <div class="text-xs text-rose-700 font-medium">Sentimen Negatif (Head 1)</div>
            <div class="text-2xl font-bold text-rose-700 mt-1">{{ round(($negCount / $totalPred) * 100, 1) }}%</div>
            <div class="text-[11px] text-slate-500 mt-1">{{ $negCount }} siswa (Bingung/Bosan/Frustrasi)</div>
        </div>

        <div class="bg-white rounded-xl border border-indigo-200 p-4">
            <div class="text-xs text-indigo-700 font-medium">Konsistensi Multitask (SECR)</div>
            <div class="text-2xl font-bold text-indigo-700 mt-1">{{ $summary['secr_percentage'] }}%</div>
            <div class="text-[11px] text-slate-500 mt-1">Keselarasan Sentimen ↔ Emosi</div>
        </div>
    </div>

    <!-- Grafik Multitask: Sentimen (3 Kelas) & Emosi Belajar (6 Kelas) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-bold text-slate-800 mb-1">Head 1: Analisis Sentimen (3 Kelas)</h2>
            <p class="text-xs text-slate-500 mb-4">Proporsi polaritas pengalaman belajar siswa</p>
            <div class="h-56 flex items-center justify-center">
                <canvas id="sentimentChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 lg:col-span-2">
            <h2 class="text-sm font-bold text-slate-800 mb-1">Head 2: Deteksi Emosi Belajar Spesifik (6 Kelas — Pekrun Control-Value Theory)</h2>
            <p class="text-xs text-slate-500 mb-4">Distribusi gradasi emosi siswa pada interaksi pembelajaran digital</p>
            <div class="h-56">
                <canvas id="emotionChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Rekomendasi Perbaikan Interaksi Pembelajaran Berbasis XAI (Rumusan Masalah 4) -->
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Rekomendasi Perbaikan Interaksi Pembelajaran Digital Berbasis Bukti XAI (RM 4)</h2>
                <p class="text-xs text-slate-500">Dihasilkan otomatis dari kombinasi distribusi Emosi, Sentimen, Dimensi Interaksi, dan Frasa Pemicu XAI (Ambang: Bingung ≥ 30%, Bosan ≥ 30%, Frustrasi ≥ 20%)</p>
            </div>
        </div>

        @if($rekomendasis->isEmpty())
            <p class="text-xs text-slate-500 py-2">Belum ada rekomendasi aktif untuk filter saat ini.</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($rekomendasis as $rek)
                    @php
                        $badgeColor = match($rek->severity) {
                            'tinggi' => 'bg-rose-50 border-rose-200 text-rose-800',
                            'sedang' => 'bg-amber-50 border-amber-200 text-amber-800',
                            default => 'bg-emerald-50 border-emerald-200 text-emerald-800',
                        };
                        $phrases = $rek->bukti_xai['trigger_phrases'] ?? [];
                    @endphp
                    <div class="rounded-xl border p-4 {{ $badgeColor }} flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2 text-xs font-semibold mb-1.5">
                                <span>{{ $rek->tipe }}</span>
                                <span class="uppercase px-2 py-0.5 rounded bg-white/80 text-[10px] border">
                                    Target: {{ $rek->tujuan }} · {{ $rek->status }}
                                </span>
                            </div>
                            <p class="text-xs leading-relaxed">{{ $rek->pesan }}</p>

                            @if(!empty($phrases))
                                <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                    <span class="text-[11px] font-semibold">Bukti Frasa XAI:</span>
                                    @foreach($phrases as $ph)
                                        <span class="text-[11px] bg-white/90 px-2 py-0.5 rounded border font-mono">{{ $ph }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="mt-3 pt-2 border-t border-black/10 flex items-center justify-between text-[11px]">
                            <span>Sesi: <strong>{{ $rek->sesi?->judul }}</strong> ({{ $rek->sesi?->kelas?->nama }})</span>
                            @if($rek->status !== 'ditindaklanjuti')
                                <form action="{{ route('guru.rekomendasi.status', $rek) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="status" value="ditindaklanjuti">
                                    <button type="submit" class="px-2.5 py-1 rounded bg-white hover:bg-slate-100 text-slate-800 font-semibold border">
                                        ✓ Tandai Ditindaklanjuti
                                    </button>
                                </form>
                            @else
                                <span class="font-semibold">✓ Sudah Ditindaklanjuti</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Peta Panas (Heatmap) 4 Dimensi Interaksi Pembelajaran Digital x 6 Emosi & Media x 6 Emosi -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Heatmap Dimensi Interaksi x Emosi -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 overflow-x-auto">
            <h2 class="text-sm font-bold text-slate-800 mb-1">Peta Panas: 4 Dimensi Interaksi Pembelajaran × Emosi</h2>
            <p class="text-xs text-slate-500 mb-3">Mengidentifikasi sumber masalah pada interaksi belajar digital siswa</p>
            <table class="w-full text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-100 text-slate-700">
                        <th class="p-2 text-left border border-slate-200">Dimensi Interaksi</th>
                        @foreach(['Senang', 'Antusias', 'Netral', 'Bingung', 'Bosan', 'Frustrasi'] as $e)
                            <th class="p-2 text-center border border-slate-200">{{ $e }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($summary['dimension_emotion_matrix'] as $dimKey => $counts)
                        <tr>
                            <td class="p-2 border border-slate-200 font-medium text-slate-800">
                                {{ $dimensiLabels[$dimKey] ?? $dimKey }}
                            </td>
                            @foreach(['Senang', 'Antusias', 'Netral', 'Bingung', 'Bosan', 'Frustrasi'] as $e)
                                @php
                                    $val = $counts[$e] ?? 0;
                                    $isNeg = in_array($e, ['Bingung', 'Bosan', 'Frustrasi'], true);
                                    $cellBg = $val === 0 ? 'bg-white text-slate-400' : ($isNeg ? 'bg-rose-50 text-rose-800 font-bold' : 'bg-emerald-50 text-emerald-800 font-bold');
                                @endphp
                                <td class="p-2 text-center border border-slate-200 {{ $cellBg }}">{{ $val }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Heatmap Media Pembelajaran x Emosi -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 overflow-x-auto">
            <h2 class="text-sm font-bold text-slate-800 mb-1">Peta Panas: Media Pembelajaran Utama × Emosi</h2>
            <p class="text-xs text-slate-500 mb-3">Memetakan respons emosional siswa pada tiap media digital (Q3 Dinamis)</p>
            <table class="w-full text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-100 text-slate-700">
                        <th class="p-2 text-left border border-slate-200">Media Digital</th>
                        @foreach(['Senang', 'Antusias', 'Netral', 'Bingung', 'Bosan', 'Frustrasi'] as $e)
                            <th class="p-2 text-center border border-slate-200">{{ $e }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($summary['media_emotion_matrix'] as $mediaName => $counts)
                        <tr>
                            <td class="p-2 border border-slate-200 font-medium text-slate-800">{{ $mediaName }}</td>
                            @foreach(['Senang', 'Antusias', 'Netral', 'Bingung', 'Bosan', 'Frustrasi'] as $e)
                                @php
                                    $val = $counts[$e] ?? 0;
                                    $isNeg = in_array($e, ['Bingung', 'Bosan', 'Frustrasi'], true);
                                    $cellBg = $val === 0 ? 'bg-white text-slate-400' : ($isNeg ? 'bg-amber-50 text-amber-900 font-bold' : 'bg-indigo-50 text-indigo-800 font-bold');
                                @endphp
                                <td class="p-2 text-center border border-slate-200 {{ $cellBg }}">{{ $val }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-4 text-center text-slate-400">Belum ada data media.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Panel Explainable AI (XAI) Global: Top Frasa N-Gram Pemicu per Emosi (Rumusan Masalah 3) -->
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-sm font-bold text-slate-900 mb-1">Panel Explainable AI (XAI): Frasa Lokal (N-Gram CNN) Pemicu Utama per Kelas Emosi (RM 3)</h2>
        <p class="text-xs text-slate-500 mb-4">Hasil ekstraksi aktivasi filter Multi-Kernel 1D-CNN ($k \in \{2,3,4\}$) dan atribusi gradien pada teks refleksi siswa</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach(['Frustrasi', 'Bingung', 'Bosan', 'Antusias', 'Senang', 'Netral'] as $emo)
                <div class="border border-slate-200 rounded-lg p-3.5 bg-slate-50/60">
                    <div class="text-xs font-bold text-slate-800 mb-2 flex items-center justify-between">
                        <span>Emosi: {{ $emo }}</span>
                        <span class="text-[11px] font-normal text-slate-500">{{ $summary['emotion_counts'][$emo] ?? 0 }} refleksi</span>
                    </div>
                    @php
                        $phrases = $summary['top_xai_by_emotion'][$emo] ?? [];
                    @endphp
                    @if(empty($phrases))
                        <p class="text-xs text-slate-400 italic">Belum ada frasa pemicu terekstrak.</p>
                    @else
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($phrases as $item)
                                <span class="text-xs bg-white border border-slate-300 rounded px-2 py-0.5 font-mono text-slate-800">
                                    "{{ $item['text'] }}" <span class="text-indigo-600 font-sans font-semibold">({{ $item['count'] }})</span>
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <!-- Daftar Sesi Refleksi & Siswa Perlu Perhatian -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Daftar Sesi Refleksi -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-bold text-slate-800 mb-3">Daftar Sesi Refleksi Kelas</h2>
            <div class="space-y-3">
                @foreach($sesiList as $s)
                    <div class="border border-slate-200 rounded-lg p-3.5 flex items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-slate-900">{{ $s->judul }}</span>
                                <span class="text-[10px] uppercase px-2 py-0.5 rounded {{ $s->status === 'dibuka' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $s->status }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ $s->mapel?->nama }} · Kelas {{ $s->kelas?->nama }} · <strong>{{ $s->refleksi_count }}</strong> refleksi
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('guru.sesi.show', $s) }}" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                                Inspeksi XAI & Detail →
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Siswa Perlu Perhatian (Disertai Bukti Frasa XAI) -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-bold text-slate-800 mb-1">Siswa Perlu Perhatian Khusus (Early Warning + Bukti XAI)</h2>
            <p class="text-xs text-slate-500 mb-3">Siswa yang terdeteksi mengalami Frustrasi, Bingung, atau Bosan pada interaksi belajar</p>
            <div class="space-y-3 max-h-96 overflow-y-auto pr-1">
                @forelse(array_slice($summary['students_needing_attention'], 0, 8) as $att)
                    <div class="border border-rose-200 bg-rose-50/40 rounded-lg p-3 text-xs">
                        <div class="flex items-center justify-between font-semibold text-slate-900">
                            <span>{{ $att['nama_siswa'] }} ({{ $att['kelas'] }} · {{ $att['media'] }})</span>
                            <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 border border-rose-300">
                                {{ $att['label_emosi'] }} ({{ round($att['confidence_emosi'] * 100) }}%) · {{ $att['label_sentimen'] }}
                            </span>
                        </div>
                        <p class="text-slate-700 mt-1 italic">"{{ $att['teks'] }}"</p>
                        <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
                            <div>
                                <span class="font-semibold">Pemicu XAI:</span>
                                @foreach($att['trigger_phrases'] as $tp)
                                    <span class="bg-white border border-rose-200 px-1.5 py-0.5 rounded font-mono text-rose-800 mr-1">"{{ $tp }}"</span>
                                @endforeach
                            </div>
                            <a href="{{ route('guru.sesi.show', $att['sesi_id']) }}" class="text-indigo-600 font-semibold hover:underline">Buka Detail XAI →</a>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Tidak ada siswa dengan indikasi emosi negatif saat ini.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const sentData = @json(array_values($summary['sentiment_counts']));
    const sentLabels = @json(array_keys($summary['sentiment_counts']));
    new Chart(document.getElementById('sentimentChart'), {
        type: 'doughnut',
        data: {
            labels: sentLabels,
            datasets: [{
                data: sentData,
                backgroundColor: ['#10b981', '#94a3b8', '#f43f5e'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    const emoData = @json(array_values($summary['emotion_counts']));
    const emoLabels = @json(array_keys($summary['emotion_counts']));
    new Chart(document.getElementById('emotionChart'), {
        type: 'bar',
        data: {
            labels: emoLabels,
            datasets: [{
                label: 'Jumlah Refleksi Siswa',
                data: emoData,
                backgroundColor: ['#10b981', '#6366f1', '#94a3b8', '#f59e0b', '#fb7185', '#e11d48'],
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
            plugins: { legend: { display: false } }
        }
    });
});
</script>
@endsection

