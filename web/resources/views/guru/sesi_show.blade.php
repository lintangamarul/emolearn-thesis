@extends('layouts.app')

@section('content')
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
}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('guru.dashboard') }}" class="text-xs font-semibold text-indigo-600 hover:underline">
            ← Kembali ke Dashboard Analitik Guru
        </a>
        <div class="flex items-center gap-2">
            <a href="{{ route('guru.sesi.export', $sesi) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                ⬇ Ekspor Laporan CSV (Plus Bukti XAI)
            </a>
            <form action="{{ route('guru.sesi.toggle', $sesi) }}" method="POST">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-lg border text-xs font-semibold {{ $sesi->status === 'dibuka' ? 'border-amber-300 bg-amber-50 text-amber-800' : 'border-emerald-300 bg-emerald-50 text-emerald-800' }}">
                    {{ $sesi->status === 'dibuka' ? 'Tutup Sesi Refleksi' : 'Buka Kembali Sesi' }}
                </button>
            </form>
        </div>
    </div>

    <!-- Header Info Sesi -->
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="text-xs font-semibold px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">
                    {{ $sesi->mapel?->nama }} · Kelas {{ $sesi->kelas?->nama }}
                </span>
                <h1 class="text-lg font-bold text-slate-900 mt-1.5">{{ $sesi->judul }}</h1>
                @if($sesi->topik)
                    <p class="text-xs text-slate-600">Topik: {{ $sesi->topik }}</p>
                @endif
            </div>
            <div class="text-right text-xs text-slate-500">
                <div>Total Respons: <strong class="text-slate-900">{{ $refleksis->count() }}</strong> siswa</div>
                <div>Konsistensi Multitask (SECR): <strong class="text-indigo-700">{{ $summary['secr_percentage'] }}%</strong></div>
            </div>
        </div>
    </div>

    <!-- Daftar Refleksi Siswa & Inspektor XAI Lokal (Token Highlighter Alpine.js - Bagian 11.2) -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900">Inspektor Explainable AI (XAI) per Refleksi Siswa</h2>
                <p class="text-xs text-slate-500">
                    Setiap kata diberi gradasi warna sesuai bobot kontribusinya terhadap prediksi <strong>Emosi (Head 2)</strong> maupun <strong>Sentimen (Head 1)</strong> berdasarkan <em>Layer Integrated Gradients</em> & <em>1D-CNN N-Gram Attribution</em>.
                </p>
            </div>
        </div>

        @forelse($refleksis as $r)
            @php
                $pred = $r->prediksi;
                $emo = $pred?->label_emosi ?? 'Netral';
                $sent = $pred?->label_sentimen ?? 'Netral';
                $isNeg = in_array($emo, ['Bingung', 'Bosan', 'Frustrasi'], true);
                $tokens = $pred?->xai_token_attributions ?? [];
                $triggersEmo = $pred?->frasa_pemicu['emotion'] ?? $pred?->frasa_pemicu ?? [];
                $triggersSent = $pred?->frasa_pemicu['sentiment'] ?? [];
            @endphp
            <div class="bg-white rounded-xl border {{ $pred?->needs_review ? 'border-amber-300' : 'border-slate-200' }} p-5 space-y-3"
                 x-data="{ xaiMode: 'emotion', openCorrect: false, tokens: @js($tokens), isNeg: @js($isNeg) }">
                <!-- Baris Atas: Identitas Siswa, Dimensi Interaksi, Media, dan Hasil Prediksi Multitask -->
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-bold text-slate-900">{{ $r->nama_siswa }}</span>
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700">Media: <strong>{{ $r->mediaUtama?->nama ?? '-' }}</strong></span>
                        <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">
                            Dimensi: {{ $dimensiLabels[$r->dimensi_interaksi] ?? $r->dimensi_interaksi }}
                        </span>
                        <span class="text-slate-500">Paham: {{ $r->skala_paham }}/5 · Nyaman: {{ $r->skala_nyaman }}/5</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="px-2.5 py-1 rounded-lg font-semibold border {{ $sent === 'Positif' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : ($sent === 'Negatif' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-slate-100 text-slate-700 border-slate-300') }}">
                            Sentimen: {{ $sent }} ({{ round(($pred?->confidence_sentimen ?? 0) * 100) }}%)
                        </span>
                        <span class="px-2.5 py-1 rounded-lg font-bold border {{ $isNeg ? 'bg-rose-600 text-white border-rose-600' : 'bg-indigo-600 text-white border-indigo-600' }}">
                            Emosi: {{ $emo }} ({{ round(($pred?->confidence_emosi ?? 0) * 100) }}%)
                        </span>
                        @if($pred && !$pred->is_consistent)
                            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold text-[11px]">⚠️ Inkonsisten</span>
                        @endif
                    </div>
                </div>

                <!-- Komponen Interaktif XAI Token Highlighter (Bebas XSS dengan x-text) -->
                <div class="bg-slate-50 rounded-xl p-4 border border-slate-200">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                        <div class="flex items-center gap-1.5 text-xs">
                            <span class="font-semibold text-slate-700 mr-1">Mode Sorotan XAI:</span>
                            <button type="button" @click="xaiMode = 'emotion'"
                                    :class="xaiMode === 'emotion' ? 'bg-indigo-600 text-white font-semibold' : 'bg-white text-slate-600 border border-slate-300'"
                                    class="px-2.5 py-1 rounded-md text-xs transition">
                                Atribusi Emosi ({{ $emo }})
                            </button>
                            <button type="button" @click="xaiMode = 'sentiment'"
                                    :class="xaiMode === 'sentiment' ? 'bg-indigo-600 text-white font-semibold' : 'bg-white text-slate-600 border border-slate-300'"
                                    class="px-2.5 py-1 rounded-md text-xs transition">
                                Atribusi Sentimen ({{ $sent }})
                            </button>
                        </div>

                        <button type="button" @click="runXaiCompare(@js($r->teks))"
                                class="text-xs font-semibold text-indigo-700 hover:underline">
                            🔬 Bandingkan 3 Metode XAI (CNN vs IG vs LIME)
                        </button>
                    </div>

                    <!-- Highlighted Tokens -->
                    @if(!empty($tokens))
                        <div class="leading-8 text-sm">
                            <template x-for="(tok, idx) in tokens" :key="idx">
                                <span class="inline-block px-1.5 py-0.5 mr-1 mb-1 rounded transition"
                                      :style="{
                                          backgroundColor: isNeg
                                              ? `rgba(244, 63, 94, ${Math.max(0.06, (xaiMode === 'emotion' ? tok.emotion_score : tok.sentiment_score) * 0.55)})`
                                              : `rgba(16, 185, 129, ${Math.max(0.06, (xaiMode === 'emotion' ? tok.emotion_score : tok.sentiment_score) * 0.55)})`,
                                          fontWeight: (xaiMode === 'emotion' ? tok.emotion_score : tok.sentiment_score) > 0.45 ? '700' : '400'
                                      }"
                                      :title="'Skor Atribusi XAI: ' + (xaiMode === 'emotion' ? tok.emotion_score : tok.sentiment_score)"
                                      x-text="tok.word"></span>
                            </template>
                        </div>
                    @else
                        <p class="text-sm text-slate-800">{{ $r->teks }}</p>
                    @endif

                    <!-- Frasa Pemicu 1D-CNN & Narasi Penjelasan XAI -->
                    <div class="mt-3 pt-2.5 border-t border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-semibold text-slate-700">Frasa Pemicu 1D-CNN ($k=2,3,4$):</span>
                            @forelse($triggersEmo as $tr)
                                @php
                                    $tText = is_array($tr) ? ($tr['text'] ?? '') : (string)$tr;
                                    $tScore = is_array($tr) ? ($tr['score'] ?? null) : null;
                                @endphp
                                <span class="bg-white border border-slate-300 px-2 py-0.5 rounded font-mono text-slate-800">
                                    "{{ $tText }}" @if($tScore)<span class="text-indigo-600 font-sans">({{ $tScore }})</span>@endif
                                </span>
                            @empty
                                <span class="text-slate-400">-</span>
                            @endforelse
                        </div>
                        <button type="button" @click="openCorrect = !openCorrect" class="text-xs text-slate-600 hover:text-indigo-700 font-medium">
                            ✏️ Koreksi Label (Human-in-the-Loop)
                        </button>
                    </div>

                    @if($pred?->xai_summary)
                        <p class="mt-2 text-xs text-slate-600 bg-white/80 px-3 py-1.5 rounded border border-slate-200">
                            <strong>Ringkasan XAI:</strong> {{ $pred->xai_summary }}
                        </p>
                    @endif
                </div>

                <!-- Form Koreksi Label Human-in-the-Loop -->
                <div x-show="openCorrect" x-cloak class="bg-amber-50/70 border border-amber-200 rounded-lg p-3.5 text-xs">
                    <form action="{{ route('guru.refleksi.correct', $r) }}" method="POST" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Label Emosi (Gold/Verified)</label>
                            <select name="label_emosi" class="rounded border border-slate-300 px-2.5 py-1.5 bg-white">
                                @foreach($emotions as $eOpt)
                                    <option value="{{ $eOpt }}" @selected($emo === $eOpt)>{{ $eOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Label Sentimen</label>
                            <select name="label_sentimen" class="rounded border border-slate-300 px-2.5 py-1.5 bg-white">
                                @foreach($sentiments as $sOpt)
                                    <option value="{{ $sOpt }}" @selected($sent === $sOpt)>{{ $sOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex-1 min-w-[200px]">
                            <label class="block font-semibold text-slate-700 mb-1">Frasa Rasional Manusia (pisahkan koma, untuk evaluasi XAI Plausibility)</label>
                            <input type="text" name="frasa_rasional" placeholder="Mis: force close, drafnya hilang" class="w-full rounded border border-slate-300 px-2.5 py-1.5 bg-white">
                        </div>
                        <button type="submit" class="px-3 py-1.5 rounded bg-indigo-600 text-white font-semibold">
                            Simpan Anotasi
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-6 text-center text-sm text-slate-500">
                Belum ada refleksi siswa pada sesi ini.
            </div>
        @endforelse
    </div>

    <!-- Modal Komparasi 3 Metode XAI (CNN N-Gram vs Integrated Gradients vs LIME - Q20) -->
    <div x-show="compareModalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl max-w-3xl w-full p-6 max-h-[90vh] overflow-y-auto shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Komparasi Metode Explainable AI (XAI) — Bab 4 Tesis</h3>
                    <p class="text-xs text-slate-500">Membandingkan 1D-CNN Filter Attribution, Layer Integrated Gradients (Captum), dan LIME beserta metrik Faithfulness</p>
                </div>
                <button type="button" @click="compareModalOpen = false" class="text-slate-500 hover:text-slate-800 text-sm font-bold">✕</button>
            </div>

            <div class="text-xs bg-slate-50 p-3 rounded-lg border border-slate-200 italic" x-text="compareText"></div>

            <template x-if="compareLoading">
                <div class="py-8 text-center text-sm text-slate-500">Menghitung atribusi CNN, Integrated Gradients, dan perturbasi LIME...</div>
            </template>

            <template x-if="compareData">
                <div class="space-y-4 text-xs">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-indigo-200 bg-indigo-50/40 rounded-lg p-3.5">
                            <div class="font-bold text-indigo-900 mb-1">1. Layer Integrated Gradients (Real-Time Default)</div>
                            <div class="text-slate-600 mb-2">
                                Comprehensiveness (↑): <strong x-text="compareData.comparison.integrated_gradients.faithfulness.comprehensiveness"></strong> ·
                                Sufficiency (↓): <strong x-text="compareData.comparison.integrated_gradients.faithfulness.sufficiency"></strong>
                            </div>
                            <div class="flex flex-wrap gap-1">
                                <template x-for="(t, i) in compareData.comparison.integrated_gradients.token_attributions" :key="i">
                                    <span class="px-1.5 py-0.5 rounded bg-white border border-indigo-200"
                                          x-text="`${t.word} (${t.emotion_score})`"></span>
                                </template>
                            </div>
                        </div>

                        <div class="border border-emerald-200 bg-emerald-50/40 rounded-lg p-3.5">
                            <div class="font-bold text-emerald-900 mb-1">2. LIME (Local Surrogate Perturbation)</div>
                            <div class="text-slate-600 mb-2">
                                Comprehensiveness (↑): <strong x-text="compareData.comparison.lime.faithfulness.comprehensiveness"></strong> ·
                                Sufficiency (↓): <strong x-text="compareData.comparison.lime.faithfulness.sufficiency"></strong>
                            </div>
                            <div class="flex flex-wrap gap-1">
                                <template x-for="(t, i) in compareData.comparison.lime.token_attributions" :key="i">
                                    <span class="px-1.5 py-0.5 rounded bg-white border border-emerald-200"
                                          x-text="`${t.word} (${t.emotion_score})`"></span>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection

