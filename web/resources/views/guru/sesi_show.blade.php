@extends('layouts.app', ['title' => $sesi->judul . ' — Inspektor XAI'])

@section('page_title', 'Detail Sesi & Inspektor XAI')
@section('breadcrumb')
    <a href="{{ route('guru.dashboard') }}" class="hover:text-indigo-600">Dashboard Analitik</a>
    <span>/</span>
    <span class="text-slate-700 font-medium">{{ $sesi->judul }}</span>
@endsection

@section('content')
@php
    $cleanDimensiLabels = [
        'konten_materi' => 'Isi & Penjelasan Materi',
        'antarmuka_ui' => 'Tampilan & Menu Antarmuka',
        'sistem_teknis' => 'Kondisi Teknis Aplikasi & Jaringan',
        'metode_interaksi' => 'Cara Kegiatan, Tugas & Diskusi',
        'tidak_spesifik' => 'Tidak Spesifik',
    ];
@endphp

<div class="space-y-6" x-data="{
    compareModalOpen: false,
    compareLoading: false,
    compareData: null,
    compareText: '',
    async runXaiCompare(text) {
        this.compareText = text;
        this.compareModalOpen = true;
        this.compareLoading = true;
        this.compareData = null;
        try {
            const res = await fetch('{{ route('guru.xai.compare') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({ text })
            });
            this.compareData = await res.json();
        } catch (e) {
            console.error(e);
        } finally {
            this.compareLoading = false;
        }
    }
}" @keydown.escape.window="compareModalOpen = false">

    <!-- Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('guru.dashboard', ['tab' => 'sesi']) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 hover:text-indigo-800">
            <span>←</span>
            <span>Kembali ke Daftar Sesi</span>
        </a>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('guru.sesi.export', $sesi) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">
                <span>⬇</span>
                <span>Ekspor Laporan CSV</span>
            </a>
            <form action="{{ route('guru.sesi.toggle', $sesi) }}" method="POST">
                @csrf
                <button type="submit"
                        class="px-3.5 py-2 rounded-xl border text-xs font-semibold transition {{ $sesi->status === 'dibuka' ? 'border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900' : 'border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-900' }}">
                    {{ $sesi->status === 'dibuka' ? 'Tutup Sesi Refleksi' : 'Buka Kembali Sesi' }}
                </button>
            </form>
        </div>
    </div>

    <!-- Header Info Sesi -->
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200">
                        {{ $sesi->mapel?->nama }} · Kelas {{ $sesi->kelas?->nama }}
                    </span>
                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $sesi->status === 'dibuka' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                        {{ $sesi->status === 'dibuka' ? 'Sesi Aktif' : 'Ditutup' }}
                    </span>
                </div>
                <h1 class="text-lg sm:text-xl font-extrabold text-slate-900">{{ $sesi->judul }}</h1>
                @if($sesi->topik)
                    <p class="text-xs sm:text-sm text-slate-600">Topik: {{ $sesi->topik }}</p>
                @endif
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <div class="rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2 text-center">
                    <div class="text-lg font-extrabold font-mono text-slate-900">{{ $refleksis->count() }}</div>
                    <div class="text-[11px] text-slate-500">Respons</div>
                </div>
                <div class="rounded-xl bg-indigo-50 border border-indigo-200 px-3.5 py-2 text-center">
                    <div class="text-lg font-extrabold font-mono text-indigo-700">{{ number_format($summary['secr_percentage'], 1) }}%</div>
                    <div class="text-[11px] text-indigo-700">Keselarasan</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Daftar Refleksi & Inspektor Explainable AI (XAI) -->
    <section class="space-y-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Inspektor Explainable AI (XAI) per Refleksi Siswa</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Setiap kata diberi gradasi warna sesuai bobot kontribusinya terhadap prediksi emosi dan sentimen. Gunakan koreksi label atau tandai untuk review bila diperlukan.
            </p>
        </div>

        @forelse($refleksis as $r)
            @php
                $pred = $r->prediksi;
                $emo = $pred?->label_emosi ?? 'Netral';
                $sent = $pred?->label_sentimen ?? 'Netral';
                $isNeg = in_array($emo, ['Bingung', 'Bosan', 'Frustrasi'], true);
                $tokens = $pred?->xai_token_attributions ?? [];
                $triggersEmo = $pred?->frasa_pemicu['emotion'] ?? $pred?->frasa_pemicu ?? [];
            @endphp
            <article class="bg-white rounded-2xl border {{ $pred?->needs_review ? 'border-amber-300' : 'border-slate-200' }} p-5 space-y-4 shadow-xs"
                     x-data="{ xaiMode: 'emotion', openCorrect: false, tokens: @js($tokens), isNeg: @js($isNeg) }">
                <!-- Metadata Baris Atas -->
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-bold text-slate-900 text-sm">{{ $r->nama_siswa }}</span>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-medium">{{ $r->mediaUtama?->nama ?? '-' }}</span>
                        <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                            {{ $cleanDimensiLabels[$r->dimensi_interaksi] ?? $r->dimensi_interaksi }}
                        </span>
                        <span class="text-slate-500">Paham {{ $r->skala_paham }}/5 · Nyaman {{ $r->skala_nyaman }}/5</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="px-2.5 py-1 rounded-lg font-semibold border {{ $sent === 'Positif' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : ($sent === 'Negatif' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-slate-100 text-slate-700 border-slate-200') }}">
                            Sentimen: {{ $sent }} ({{ round(($pred?->confidence_sentimen ?? 0) * 100) }}%)
                        </span>
                        <span class="px-2.5 py-1 rounded-lg font-bold border {{ $isNeg ? 'bg-rose-600 text-white border-rose-600' : 'bg-indigo-600 text-white border-indigo-600' }}">
                            Emosi: {{ $emo }} ({{ round(($pred?->confidence_emosi ?? 0) * 100) }}%)
                        </span>
                        @if($pred && !$pred->is_consistent)
                            <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-900 font-semibold text-[11px]">Perlu Cek Keselarasan</span>
                        @endif
                    </div>
                </div>

                <!-- Komponen Interaktif XAI Token Highlighter (Aman XSS dengan x-text) -->
                <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/90 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 text-xs">
                            <span class="font-semibold text-slate-600 mr-1">Sorotan Kata Kunci:</span>
                            <button type="button" @click="xaiMode = 'emotion'"
                                    :class="xaiMode === 'emotion' ? 'bg-indigo-600 text-white font-semibold' : 'bg-white text-slate-600 border border-slate-300'"
                                    class="px-2.5 py-1 rounded-lg text-xs transition">
                                Emosi ({{ $emo }})
                            </button>
                            <button type="button" @click="xaiMode = 'sentiment'"
                                    :class="xaiMode === 'sentiment' ? 'bg-indigo-600 text-white font-semibold' : 'bg-white text-slate-600 border border-slate-300'"
                                    class="px-2.5 py-1 rounded-lg text-xs transition">
                                Sentimen ({{ $sent }})
                            </button>
                        </div>

                        <button type="button" @click="runXaiCompare(@js($r->teks))"
                                class="text-xs font-semibold text-indigo-700 hover:text-indigo-900 hover:underline">
                            Bandingkan Metode XAI (CNN vs IG vs LIME) →
                        </button>
                    </div>

                    @if(!empty($tokens))
                        <div class="leading-8 text-sm text-slate-900">
                            <template x-for="(tok, idx) in tokens" :key="idx">
                                <span class="inline-block px-1.5 py-0.5 mr-1 mb-1 rounded transition"
                                      :style="{
                                          backgroundColor: isNeg
                                              ? `rgba(244, 63, 94, ${Math.max(0.05, (xaiMode === 'emotion' ? tok.emotion_score : tok.sentiment_score) * 0.50)})`
                                              : `rgba(16, 185, 129, ${Math.max(0.05, (xaiMode === 'emotion' ? tok.emotion_score : tok.sentiment_score) * 0.50)})`,
                                          fontWeight: (xaiMode === 'emotion' ? tok.emotion_score : tok.sentiment_score) > 0.45 ? '700' : '400'
                                      }"
                                      :title="'Skor Atribusi XAI: ' + (xaiMode === 'emotion' ? tok.emotion_score : tok.sentiment_score)"
                                      x-text="tok.word"></span>
                            </template>
                        </div>
                    @else
                        <p class="text-sm text-slate-800">{{ $r->teks }}</p>
                    @endif

                    <!-- Frasa Pemicu 1D-CNN & Aksi Human-in-the-Loop -->
                    <div class="pt-3 border-t border-slate-200/80 flex flex-col md:flex-row md:items-center md:justify-between gap-2.5 text-xs">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-semibold text-slate-600">Frasa Pemicu 1D-CNN (k ∈ {2, 3, 4}):</span>
                            @forelse($triggersEmo as $tr)
                                @php
                                    $tText = is_array($tr) ? ($tr['text'] ?? '') : (string)$tr;
                                    $tScore = is_array($tr) ? ($tr['score'] ?? null) : null;
                                @endphp
                                <span class="bg-white border border-slate-300 px-2 py-0.5 rounded-md font-mono text-slate-800">
                                    "{{ $tText }}" @if($tScore)<span class="text-indigo-600 font-sans font-semibold">({{ number_format((float)$tScore, 2) }})</span>@endif
                                </span>
                            @empty
                                <span class="text-slate-400">-</span>
                            @endforelse
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <form action="{{ route('guru.refleksi.flag', $r) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="px-2.5 py-1 rounded-lg border text-xs font-semibold transition {{ $pred?->needs_review ? 'border-amber-300 bg-amber-100 text-amber-900' : 'border-slate-300 bg-white text-slate-600 hover:bg-amber-50 hover:text-amber-900' }}">
                                    ⚑ {{ $pred?->needs_review ? 'Ditandai Review' : 'Tandai untuk Review/Anotasi' }}
                                </button>
                            </form>
                            <button type="button" @click="openCorrect = !openCorrect"
                                    class="px-2.5 py-1 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold transition">
                                ✏️ Koreksi Label
                            </button>
                        </div>
                    </div>

                    @if($pred?->xai_summary)
                        <p class="text-xs text-slate-600 bg-white px-3 py-2 rounded-lg border border-slate-200">
                            <strong class="text-slate-800">Ringkasan Penjelasan:</strong> {{ $pred->xai_summary }}
                        </p>
                    @endif
                </div>

                <!-- Form Koreksi Label Human-in-the-Loop -->
                <div x-show="openCorrect" x-cloak x-transition class="bg-amber-50/70 border border-amber-200 rounded-xl p-4 text-xs">
                    <form action="{{ route('guru.refleksi.correct', $r) }}" method="POST" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Label Emosi (Terverifikasi)</label>
                            <select name="label_emosi" class="rounded-lg border border-slate-300 px-3 py-1.5 bg-white">
                                @foreach($emotions as $eOpt)
                                    <option value="{{ $eOpt }}" @selected($emo === $eOpt)>{{ $eOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Label Sentimen</label>
                            <select name="label_sentimen" class="rounded-lg border border-slate-300 px-3 py-1.5 bg-white">
                                @foreach($sentiments as $sOpt)
                                    <option value="{{ $sOpt }}" @selected($sent === $sOpt)>{{ $sOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex-1 min-w-[200px]">
                            <label class="block font-bold text-slate-700 mb-1">Frasa Bukti Manusia (pisahkan koma, opsional)</label>
                            <input type="text" name="frasa_rasional" placeholder="Mis: force close, drafnya hilang"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-1.5 bg-white">
                        </div>
                        <button type="submit" class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">
                            Simpan Koreksi
                        </button>
                    </form>
                </div>
            </article>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Belum ada refleksi siswa pada sesi ini.
            </div>
        @endforelse
    </section>

    <!-- Modal Komparasi Metode XAI (CNN N-Gram vs Integrated Gradients vs LIME) -->
    <div x-show="compareModalOpen" x-cloak
         class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-[1px] flex items-center justify-center p-4"
         @click.self="compareModalOpen = false">
        <div class="bg-white rounded-2xl max-w-3xl w-full p-6 max-h-[90vh] overflow-y-auto shadow-xl border border-slate-200 space-y-4">
            <div class="flex items-start justify-between border-b border-slate-200 pb-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Komparasi Metode Explainable AI (XAI)</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Perbandingan 1D-CNN N-Gram Attribution, Layer Integrated Gradients, dan LIME beserta skor Faithfulness</p>
                </div>
                <button type="button" @click="compareModalOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 font-bold">✕</button>
            </div>

            <div class="text-xs bg-slate-50 p-3.5 rounded-xl border border-slate-200 italic text-slate-700" x-text="compareText"></div>

            <template x-if="compareLoading">
                <div class="py-10 text-center text-sm text-slate-500">Menghitung atribusi CNN, Integrated Gradients, dan perturbasi LIME...</div>
            </template>

            <template x-if="compareData">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <div class="border border-indigo-200 bg-indigo-50/40 rounded-xl p-4">
                        <div class="font-bold text-indigo-950 mb-1">1. Layer Integrated Gradients</div>
                        <div class="text-slate-600 mb-3 font-mono text-[11px]">
                            Comprehensiveness (↑): <strong x-text="Number(compareData.comparison.integrated_gradients.faithfulness.comprehensiveness).toFixed(3)"></strong> ·
                            Sufficiency (↓): <strong x-text="Number(compareData.comparison.integrated_gradients.faithfulness.sufficiency).toFixed(3)"></strong>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="(t, i) in compareData.comparison.integrated_gradients.token_attributions" :key="i">
                                <span class="px-2 py-0.5 rounded-md bg-white border border-indigo-200 font-mono text-[11px]"
                                      x-text="`${t.word} (${Number(t.emotion_score).toFixed(2)})`"></span>
                            </template>
                        </div>
                    </div>

                    <div class="border border-emerald-200 bg-emerald-50/40 rounded-xl p-4">
                        <div class="font-bold text-emerald-950 mb-1">2. LIME (Local Surrogate Perturbation)</div>
                        <div class="text-slate-600 mb-3 font-mono text-[11px]">
                            Comprehensiveness (↑): <strong x-text="Number(compareData.comparison.lime.faithfulness.comprehensiveness).toFixed(3)"></strong> ·
                            Sufficiency (↓): <strong x-text="Number(compareData.comparison.lime.faithfulness.sufficiency).toFixed(3)"></strong>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="(t, i) in compareData.comparison.lime.token_attributions" :key="i">
                                <span class="px-2 py-0.5 rounded-md bg-white border border-emerald-200 font-mono text-[11px]"
                                      x-text="`${t.word} (${Number(t.emotion_score).toFixed(2)})`"></span>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection
