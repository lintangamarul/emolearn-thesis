@extends('layouts.app', ['title' => 'Isi Refleksi Belajar — EmoLearn'])

@section('page_title', 'Isi Refleksi Belajar')
@section('breadcrumb')
    <a href="{{ route('murid.dashboard') }}" class="hover:text-indigo-600">Beranda Refleksi</a>
    <span>/</span>
    <span class="text-slate-700 font-medium">Formulir</span>
@endsection

@section('content')
<div class="max-w-2xl mx-auto space-y-5"
     x-data="{
         teks: @js(old('teks', '')),
         skalaPaham: @js((int) old('skala_paham', 4)),
         skalaNyaman: @js((int) old('skala_nyaman', 4)),
         get wordCount() {
             const t = this.teks.trim();
             return t ? t.split(/\s+/).length : 0;
         }
     }">

    <div>
        <a href="{{ route('murid.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 hover:text-indigo-800">
            <span>←</span>
            <span>Kembali ke Beranda Refleksi</span>
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <!-- Header Sesi -->
        <div class="p-6 border-b border-slate-200 bg-slate-50/70">
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200">
                    {{ $sesi->mapel?->nama }}
                </span>
                <span class="text-xs font-medium text-slate-600">Kelas {{ $sesi->kelas?->nama }}</span>
                <span class="text-xs text-slate-400">·</span>
                <span class="text-xs text-slate-600">Guru: {{ $sesi->guru?->clean_name ?? '-' }}</span>
            </div>
            <h1 class="text-lg sm:text-xl font-extrabold text-slate-900">{{ $sesi->judul }}</h1>
            @if($sesi->topik)
                <p class="text-xs sm:text-sm text-slate-600 mt-1">Topik: {{ $sesi->topik }}</p>
            @endif
            <div class="mt-3 rounded-xl bg-white border border-slate-200 px-3.5 py-2.5 text-xs text-slate-600 flex items-start gap-2">
                <span class="text-indigo-600 shrink-0 mt-0.5">ℹ</span>
                <span>Jawabanmu bersifat jujur dan santai — tidak memengaruhi nilai rapor, melainkan membantu gurumu memahami kebutuhan belajarmu.</span>
            </div>
        </div>

        <form action="{{ route('murid.submit', $sesi) }}" method="POST" class="p-6 space-y-6">
            @csrf

            <!-- 1. Media Utama -->
            <div>
                <label for="media_utama_id" class="block text-sm font-bold text-slate-900 mb-1.5">
                    1. Media belajar digital apa yang paling kamu pakai hari ini? <span class="text-rose-600">*</span>
                </label>
                <select id="media_utama_id" name="media_utama_id" required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">-- Pilih 1 Media Utama --</option>
                    @foreach($opsiMedia as $media)
                        <option value="{{ $media->id }}" @selected(old('media_utama_id') == $media->id)>
                            {{ $media->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- 2. Bagian Belajar yang Paling Berpengaruh -->
            <div>
                <label class="block text-sm font-bold text-slate-900 mb-2">
                    2. Bagian belajar mana yang paling memengaruhi perasaanmu hari ini? <span class="text-rose-600">*</span>
                </label>
                <div class="grid grid-cols-1 gap-2">
                    @foreach($dimensiLabels as $key => $label)
                        <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/40 cursor-pointer text-sm transition has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50/60">
                            <input type="radio" name="dimensi_interaksi" value="{{ $key }}"
                                   @checked(old('dimensi_interaksi', 'konten_materi') === $key) required
                                   class="text-indigo-600 focus:ring-indigo-500">
                            <span class="font-medium text-slate-800">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- 3. Cerita Pengalaman & Perasaan -->
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                    <label for="teks" class="block text-sm font-bold text-slate-900">
                        3. Ceritakan pengalaman dan perasaanmu belajar hari ini <span class="text-rose-600">*</span>
                    </label>
                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full"
                          :class="wordCount >= 5 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200'">
                        <span x-text="wordCount"></span> kata (min. 5 kata)
                    </span>
                </div>
                <textarea id="teks" name="teks" rows="4" x-model="teks" required maxlength="500"
                          placeholder="Contoh: Waktu menyimak video dan mengerjakan latihan tadi, penjelasannya..., sehingga saya merasa..."
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"></textarea>
                <p class="text-xs text-slate-500 mt-1">Tulis 1–3 kalimat dengan bahasamu sendiri, boleh santai seperti bercerita biasa.</p>
            </div>

            <!-- 4 & 5. Skala Pemahaman & Kenyamanan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/50">
                    <label for="skala_paham" class="block text-xs font-bold text-slate-800 mb-2">
                        4. Seberapa paham kamu dengan materi hari ini?
                    </label>
                    <select id="skala_paham" name="skala_paham" required
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <option value="5" @selected(old('skala_paham') == 5)>5 — Sangat Paham</option>
                        <option value="4" @selected(old('skala_paham', 4) == 4)>4 — Cukup Paham</option>
                        <option value="3" @selected(old('skala_paham') == 3)>3 — Biasa Saja</option>
                        <option value="2" @selected(old('skala_paham') == 2)>2 — Kurang Paham</option>
                        <option value="1" @selected(old('skala_paham') == 1)>1 — Belum Paham</option>
                    </select>
                </div>

                <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/50">
                    <label for="skala_nyaman" class="block text-xs font-bold text-slate-800 mb-2">
                        5. Seberapa nyaman kamu memakai media belajar tadi?
                    </label>
                    <select id="skala_nyaman" name="skala_nyaman" required
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <option value="5" @selected(old('skala_nyaman') == 5)>5 — Sangat Nyaman & Lancar</option>
                        <option value="4" @selected(old('skala_nyaman', 4) == 4)>4 — Nyaman</option>
                        <option value="3" @selected(old('skala_nyaman') == 3)>3 — Biasa Saja</option>
                        <option value="2" @selected(old('skala_nyaman') == 2)>2 — Agak Mengganggu</option>
                        <option value="1" @selected(old('skala_nyaman') == 1)>1 — Sulit Dipakai / Sering Error</option>
                    </select>
                </div>
            </div>

            <!-- 6. Pilihan Perasaan Mandiri (Opsional) -->
            <div class="pt-4 border-t border-slate-200">
                <label class="block text-xs font-bold text-slate-800 mb-2">
                    6. (Opsional) Kalau harus memilih satu, perasaanmu saat belajar tadi paling dekat dengan:
                </label>
                <div class="grid grid-cols-3 sm:grid-cols-6 gap-2 text-center text-xs">
                    @foreach([
                        'Senang' => ['emoji' => '😊', 'label' => 'Senang'],
                        'Antusias' => ['emoji' => '🔥', 'label' => 'Antusias'],
                        'Netral' => ['emoji' => '😐', 'label' => 'Netral'],
                        'Bingung' => ['emoji' => '🤔', 'label' => 'Bingung'],
                        'Bosan' => ['emoji' => '🥱', 'label' => 'Bosan'],
                        'Frustrasi' => ['emoji' => '😣', 'label' => 'Frustrasi'],
                    ] as $val => $opt)
                        <label class="border border-slate-200 rounded-xl py-2.5 px-1 cursor-pointer hover:border-indigo-300 hover:bg-indigo-50/40 flex flex-col items-center gap-1 transition has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50">
                            <input type="radio" name="emosi_mandiri" value="{{ $val }}" @checked(old('emosi_mandiri') === $val) class="sr-only">
                            <span class="text-lg leading-none">{{ $opt['emoji'] }}</span>
                            <span class="font-semibold text-slate-700">{{ $opt['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="pt-2 flex flex-col sm:flex-row sm:items-center sm:justify-end gap-3">
                <a href="{{ route('murid.dashboard') }}" class="text-center px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-semibold">
                    Batal
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-sm shadow-indigo-600/20 transition">
                    Kirim Refleksi Belajar
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
