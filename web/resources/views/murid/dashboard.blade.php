@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Halo, {{ $user->name }}! 👋</h1>
            <p class="text-sm text-slate-600">
                Kelas: <span class="font-semibold">{{ $user->kelas?->nama ?? 'VIII-A' }}</span> · Ceritakan pengalaman dan perasaanmu setelah belajar menggunakan media pembelajaran digital hari ini.
            </p>
        </div>
        <div class="text-xs bg-indigo-50 text-indigo-800 border border-indigo-200 rounded-lg px-3 py-2">
            💡 Jawabanmu akan dibaca oleh Bapak/Ibu Guru pengampu untuk membantu membuat pembelajaran berikutnya lebih nyaman.
        </div>
    </div>

    <!-- Sesi Refleksi Aktif -->
    <div>
        <h2 class="text-base font-bold text-slate-800 mb-3">Sesi Refleksi Interaksi Pembelajaran Aktif</h2>
        @if($sesiAktif->isEmpty())
            <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-500">
                Belum ada sesi refleksi aktif untuk kelasmu saat ini.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($sesiAktif as $sesi)
                    @php
                        $sudah = in_array($sesi->id, $sudahDiisiIds, true);
                    @endphp
                    <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="text-xs font-semibold px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    {{ $sesi->mapel?->nama ?? 'Mata Pelajaran' }}
                                </span>
                                <span class="text-xs text-slate-500">{{ $sesi->kelas?->nama }}</span>
                            </div>
                            <h3 class="font-bold text-slate-900 text-base">{{ $sesi->judul }}</h3>
                            @if($sesi->topik)
                                <p class="text-xs text-slate-600 mt-1">Topik: {{ $sesi->topik }}</p>
                            @endif
                            <p class="text-xs text-slate-500 mt-1">Pengampu: {{ $sesi->guru?->name }}</p>
                        </div>

                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                            @if($sudah)
                                <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-3 py-1.5 rounded-lg border border-emerald-200">
                                    ✓ Sudah Diisi
                                </span>
                            @else
                                <a href="{{ route('murid.form', $sesi) }}"
                                   class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                                    Isi Refleksi Sekarang →
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Riwayat Refleksi Siswa (Menampilkan Pesan Suportif, Bukan Skor Negatif Mentah - Bagian 7.3) -->
    <div>
        <h2 class="text-base font-bold text-slate-800 mb-3">Riwayat Refleksi Belajarmu</h2>
        @if($riwayat->isEmpty())
            <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-500">
                Kamu belum memiliki riwayat refleksi yang dikirim.
            </div>
        @else
            <div class="space-y-3">
                @foreach($riwayat as $item)
                    @php
                        $emo = $item->prediksi?->label_emosi ?? 'Netral';
                        $pesanSuportif = $supportiveMessages[$emo] ?? $supportiveMessages['Netral'];
                    @endphp
                    <div class="bg-white rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 mb-1.5">
                            <span class="font-semibold text-slate-800">{{ $item->sesi?->judul }} ({{ $item->sesi?->mapel?->nama }})</span>
                            <span>Media: <strong>{{ $item->mediaUtama?->nama ?? '-' }}</strong> · {{ $item->submitted_at?->format('d M Y H:i') }}</span>
                        </div>
                        <p class="text-sm text-slate-700 italic">"{{ $item->teks }}"</p>
                        <div class="mt-3 bg-slate-50 border border-slate-200 rounded-lg p-3 text-xs text-slate-700">
                            <span class="font-semibold text-indigo-700">Pesan untukmu:</span> {{ $pesanSuportif }}
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection

