@extends('layouts.app', ['title' => 'Beranda Refleksi Siswa — EmoLearn'])

@section('page_title', 'Beranda Refleksi Belajar')
@section('breadcrumb')
    <span>Siswa</span>
    <span>/</span>
    <span class="text-slate-700 font-medium">Ruang Refleksi</span>
@endsection

@section('content')
@php
    $initialTab = request()->query('tab') === 'riwayat' ? 'riwayat' : 'perlu-diisi';
    $pendingCount = $sesiPerluDiisi->count();
    $doneCount = $riwayat->count();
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

    <!-- Hero Sambutan & Ringkasan Progres Sederhana -->
    <section class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-2 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-full">
                    <span>Kelas {{ $user->kelas?->nama ?? 'VIII-A' }}</span>
                    <span>·</span>
                    <span>Refleksi Pembelajaran Digital</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">
                    Halo, {{ $user->clean_name }}!
                </h1>
                <p class="text-sm text-slate-600 max-w-2xl">
                    Ceritakan pengalamanmu setelah belajar hari ini. Ceritamu membantu Bapak/Ibu Guru membuat materi dan media belajar berikutnya lebih nyaman diikuti.
                </p>
            </div>

            <!-- Ringkasan Progres (2 Kartu Ringkas) -->
            <div class="grid grid-cols-2 gap-3 shrink-0">
                <button type="button" @click="switchTab('perlu-diisi')"
                        class="text-left rounded-xl border p-3.5 min-w-[150px] transition {{ $pendingCount > 0 ? 'border-amber-200 bg-amber-50/70 hover:bg-amber-50' : 'border-slate-200 bg-slate-50 hover:bg-slate-100' }}">
                    <div class="text-2xl font-extrabold {{ $pendingCount > 0 ? 'text-amber-700' : 'text-slate-700' }}">{{ $pendingCount }}</div>
                    <div class="text-xs font-semibold text-slate-700 mt-0.5">Refleksi Menunggu Diisi</div>
                </button>
                <button type="button" @click="switchTab('riwayat')"
                        class="text-left rounded-xl border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-50 p-3.5 min-w-[150px] transition">
                    <div class="text-2xl font-extrabold text-emerald-700">{{ $doneCount }}</div>
                    <div class="text-xs font-semibold text-slate-700 mt-0.5">Refleksi Selesai</div>
                </button>
            </div>
        </div>
    </section>

    <!-- Tab Navigasi Ruang Murid -->
    <div class="border-b border-slate-200 flex items-center gap-2 overflow-x-auto">
        <button type="button" @click="switchTab('perlu-diisi')"
                :class="activeTab === 'perlu-diisi'
                    ? 'border-indigo-600 text-indigo-700 font-bold'
                    : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300 font-medium'"
                class="inline-flex items-center gap-2 px-4 py-3 border-b-2 text-sm whitespace-nowrap transition">
            <span>Perlu Diisi</span>
            <span class="text-xs px-2 py-0.5 rounded-full font-bold"
                  :class="activeTab === 'perlu-diisi' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-600'">
                {{ $pendingCount }}
            </span>
        </button>

        <button type="button" @click="switchTab('riwayat')"
                :class="activeTab === 'riwayat'
                    ? 'border-indigo-600 text-indigo-700 font-bold'
                    : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300 font-medium'"
                class="inline-flex items-center gap-2 px-4 py-3 border-b-2 text-sm whitespace-nowrap transition">
            <span>Sudah Diisi / Riwayat</span>
            <span class="text-xs px-2 py-0.5 rounded-full font-bold"
                  :class="activeTab === 'riwayat' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-600'">
                {{ $doneCount }}
            </span>
        </button>
    </div>

    <!-- TAB 1: Perlu Diisi -->
    <section x-show="activeTab === 'perlu-diisi'" x-cloak class="space-y-4">
        @if($sesiPerluDiisi->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <h2 class="text-base font-bold text-slate-900">Semua refleksi aktif sudah kamu isi!</h2>
                <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                    Kerja bagus! Kamu bisa melihat kembali catatan refleksi yang sudah dikirim pada tab <strong>Sudah Diisi / Riwayat</strong>.
                </p>
                @if($doneCount > 0)
                    <button type="button" @click="switchTab('riwayat')"
                            class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                        Lihat Riwayat Refleksi →
                    </button>
                @endif
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($sesiPerluDiisi as $sesi)
                    <article class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between hover:border-indigo-300 hover:shadow-sm transition">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                                    {{ $sesi->mapel?->nama ?? 'Mata Pelajaran' }}
                                </span>
                                <span class="text-xs font-medium text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">
                                    Menunggu diisi
                                </span>
                            </div>

                            <h3 class="font-bold text-slate-900 text-base leading-snug">{{ $sesi->judul }}</h3>
                            @if($sesi->topik)
                                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">Topik: {{ $sesi->topik }}</p>
                            @endif

                            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                                <span>Guru: <strong class="text-slate-700">{{ $sesi->guru?->clean_name ?? '-' }}</strong></span>
                                <span>Kelas {{ $sesi->kelas?->nama }}</span>
                            </div>
                        </div>

                        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                            <span class="text-[11px] text-slate-400">Estimasi waktu: ± 2 menit</span>
                            <a href="{{ route('murid.form', $sesi) }}"
                               class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition">
                                <span>Isi Refleksi Sekarang</span>
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <!-- TAB 2: Sudah Diisi / Riwayat -->
    <section x-show="activeTab === 'riwayat'" x-cloak class="space-y-4">
        @if($riwayat->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center">
                <h2 class="text-base font-bold text-slate-900">Belum ada riwayat refleksi</h2>
                <p class="text-xs text-slate-500 mt-1">Refleksi yang sudah kamu kirim akan tersimpan rapi di sini beserta pesan penyemangat untukmu.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach($riwayat as $item)
                    @php
                        $fb = $feedbackMap[$item->id] ?? ['tone' => 'neutral', 'message' => $supportiveMessages['Netral']];
                        $fbCardStyle = match($fb['tone']) {
                            'positive' => 'bg-emerald-50/70 border-emerald-200 text-emerald-950',
                            'empathetic' => 'bg-indigo-50/70 border-indigo-200 text-indigo-950',
                            default => 'bg-slate-50 border-slate-200 text-slate-800',
                        };
                        $fbBadgeStyle = match($fb['tone']) {
                            'positive' => 'text-emerald-700',
                            'empathetic' => 'text-indigo-700',
                            default => 'text-slate-700',
                        };
                    @endphp
                    <article class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                        <!-- Metadata Header -->
                        <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-slate-100">
                            <div>
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                                        {{ $item->sesi?->mapel?->nama ?? 'Mata Pelajaran' }}
                                    </span>
                                    <span class="text-xs font-medium px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700">
                                        Media: {{ $item->mediaUtama?->nama ?? '-' }}
                                    </span>
                                </div>
                                <h3 class="text-sm sm:text-base font-bold text-slate-900">{{ $item->sesi?->judul ?? 'Sesi Refleksi' }}</h3>
                            </div>
                            <div class="text-right text-xs text-slate-500">
                                <span class="inline-flex items-center gap-1 text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full font-semibold mb-1">
                                    ✓ Selesai
                                </span>
                                <div>{{ $item->submitted_at?->format('d M Y, H:i') }}</div>
                            </div>
                        </div>

                        <!-- Teks Refleksi Siswa -->
                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Catatan Refleksimu</div>
                            <p class="text-sm text-slate-700 leading-relaxed bg-slate-50/70 rounded-xl p-3.5 border border-slate-200/70">
                                "{{ $item->teks }}"
                            </p>
                        </div>

                        <!-- Blok Pesan Penyemangat -->
                        <div class="rounded-xl border p-4 {{ $fbCardStyle }} flex items-start gap-3">
                            <span class="shrink-0 w-8 h-8 rounded-lg bg-white border border-current/10 flex items-center justify-center {{ $fbBadgeStyle }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                </svg>
                            </span>
                            <div class="text-xs sm:text-sm leading-relaxed">
                                <div class="font-bold {{ $fbBadgeStyle }} mb-0.5">Pesan Penyemangat</div>
                                <p>{{ $fb['message'] }}</p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
