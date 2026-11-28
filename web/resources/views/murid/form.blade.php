@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto" x-data="{
    teks: @js(old('teks', '')),
    get wordCount() {
        const t = this.teks.trim();
        return t ? t.split(/\s+/).length : 0;
    }
}">
    <div class="mb-4">
        <a href="{{ route('murid.dashboard') }}" class="text-xs font-medium text-indigo-600 hover:underline">← Kembali ke Beranda Siswa</a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
        <div class="border-b border-slate-200 pb-4 mb-5">
            <span class="text-xs font-semibold px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">
                {{ $sesi->mapel?->nama }} · {{ $sesi->kelas?->nama }}
            </span>
            <h1 class="text-lg font-bold text-slate-900 mt-2">{{ $sesi->judul }}</h1>
            @if($sesi->topik)
                <p class="text-xs text-slate-600 mt-0.5">Topik: {{ $sesi->topik }}</p>
            @endif
            <p class="text-xs text-slate-500 mt-2 bg-slate-50 p-2.5 rounded-lg border border-slate-200">
                🔒 <strong>Informasi Transparansi:</strong> Gurumu dapat membaca jawaban refleksi ini untuk memahami kondisi belajarmu dan memperbaiki kualitas media/materi pelajaran.
            </p>
        </div>

        <form action="{{ route('murid.submit', $sesi) }}" method="POST" class="space-y-5">
            @csrf

            <!-- 1. Pilih Media Utama (Dinamis - Q3 & Q13) -->
            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-1.5">
                    1. Media digital apa yang paling kamu pakai pada sesi belajar ini? <span class="text-rose-600">*</span>
                </label>
                <select name="media_utama_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500">
                    <option value="">-- Pilih 1 Media Utama --</option>
                    @foreach($opsiMedia as $media)
                        <option value="{{ $media->id }}" @selected(old('media_utama_id') == $media->id)>
                            {{ $media->nama }} ({{ ucfirst($media->jenis) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- 2. Pilih Dimensi Interaksi Pembelajaran Digital -->
            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-1.5">
                    2. Bagian interaksi mana yang paling memengaruhi pengalamanmu tadi? <span class="text-rose-600">*</span>
                </label>
                <div class="grid grid-cols-1 gap-2">
                    @foreach($dimensiLabels as $key => $label)
                        <label class="flex items-center gap-2.5 p-2.5 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer text-xs sm:text-sm">
                            <input type="radio" name="dimensi_interaksi" value="{{ $key }}"
                                   @checked(old('dimensi_interaksi', 'konten_materi') === $key) required
                                   class="text-indigo-600 focus:ring-indigo-500">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- 3. Teks Refleksi (Input Utama Multitask IndoBERT-CNN + XAI) -->
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-sm font-semibold text-slate-800">
                        3. Ceritakan pengalaman dan perasaanmu selama berinteraksi dengan media/materi hari ini <span class="text-rose-600">*</span>
                    </label>
                    <span class="text-xs font-medium" :class="wordCount >= 5 ? 'text-emerald-600' : 'text-amber-600'">
                        <span x-text="wordCount"></span> kata (min. 5 kata)
                    </span>
                </div>
                <textarea name="teks" rows="4" x-model="teks" required maxlength="500"
                    placeholder="Contoh: Waktu menyimak video dan mengerjakan kuis tadi, penjelasannya..., sehingga saya merasa..."
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500"></textarea>
                <p class="text-[11px] text-slate-500 mt-1">Tuliskan 1–3 kalimat dengan bahasamu sendiri (boleh santai atau formal).</p>
            </div>

            <!-- 4 & 5. Skala Paham & Nyaman -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">
                        4. Seberapa paham kamu dengan materi hari ini? (1–5)
                    </label>
                    <select name="skala_paham" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="5" @selected(old('skala_paham') == 5)>5 — Sangat Paham 🤩</option>
                        <option value="4" @selected(old('skala_paham', 4) == 4)>4 — Paham 🙂</option>
                        <option value="3" @selected(old('skala_paham') == 3)>3 — Cukup / Biasa 😐</option>
                        <option value="2" @selected(old('skala_paham') == 2)>2 — Kurang Paham 😕</option>
                        <option value="1" @selected(old('skala_paham') == 1)>1 — Belum Paham Sama Sekali 😵</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">
                        5. Seberapa nyaman kamu memakai media tadi? (1–5)
                    </label>
                    <select name="skala_nyaman" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="5" @selected(old('skala_nyaman') == 5)>5 — Sangat Nyaman & Lancar 🚀</option>
                        <option value="4" @selected(old('skala_nyaman', 4) == 4)>4 — Nyaman 🙂</option>
                        <option value="3" @selected(old('skala_nyaman') == 3)>3 — Biasa Saja 😐</option>
                        <option value="2" @selected(old('skala_nyaman') == 2)>2 — Agak Mengganggu ⚠️</option>
                        <option value="1" @selected(old('skala_nyaman') == 1)>1 — Sering Error / Sulit Dipakai 💢</option>
                    </select>
                </div>
            </div>

            <!-- 6. Emosi Mandiri Opsional (Untuk Validasi Gold Label) -->
            <div class="pt-2 border-t border-slate-100">
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                    6. (Opsional) Kalau harus memilih satu, perasaanmu saat belajar tadi paling dekat dengan:
                </label>
                <div class="grid grid-cols-3 sm:grid-cols-6 gap-2 text-center text-xs">
                    @foreach([
                        'Senang' => '😊 Senang',
                        'Antusias' => '🔥 Antusias',
                        'Netral' => '😐 Netral',
                        'Bingung' => '🤔 Bingung',
                        'Bosan' => '🥱 Bosan',
                        'Frustrasi' => '😣 Frustrasi',
                    ] as $val => $lbl)
                        <label class="border border-slate-200 rounded-lg py-2 px-1 cursor-pointer hover:bg-indigo-50 flex flex-col items-center gap-1">
                            <input type="radio" name="emosi_mandiri" value="{{ $val }}" @checked(old('emosi_mandiri') === $val)>
                            <span>{{ $lbl }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="pt-3">
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 rounded-lg text-sm">
                    Kirim Refleksi Pembelajaran
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

