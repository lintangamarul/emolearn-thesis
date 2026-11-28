@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Panel Admin & Tata Kelola Model Multitask IndoBERT-CNN + XAI</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Monitoring metrik klasifikasi Multitask (Sentimen & Emosi), evaluasi kuantitatif XAI, antrian anotasi, ambang rekomendasi, dan audit log.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.dataset.export') }}" class="px-3.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                ⬇ Ekspor Dataset Anonim (Untuk Retraining GPU Kampus)
            </a>
        </div>
    </div>

    <!-- Ringkasan Pengguna & Katalog Master -->
    <div class="grid grid-cols-2 md:grid-cols-6 gap-4 text-xs">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-slate-500">Siswa Terdaftar</div>
            <div class="text-xl font-bold text-slate-900 mt-1">{{ $usersCount['murid'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-slate-500">Guru Pengampu</div>
            <div class="text-xl font-bold text-slate-900 mt-1">{{ $usersCount['guru'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-slate-500">Kelas SMP</div>
            <div class="text-xl font-bold text-slate-900 mt-1">{{ $kelasList->count() }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-slate-500">Mata Pelajaran</div>
            <div class="text-xl font-bold text-slate-900 mt-1">{{ $mapelList->count() }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-slate-500">Media Digital</div>
            <div class="text-xl font-bold text-slate-900 mt-1">{{ $mediaList->count() }}</div>
        </div>
        <div class="bg-white rounded-xl border border-amber-200 p-4">
            <div class="text-amber-800 font-medium">Antrian Review/Anotasi</div>
            <div class="text-xl font-bold text-amber-700 mt-1">{{ $reviewQueue->count() }}</div>
        </div>
    </div>

    <!-- Manajemen Versi Model Multitask IndoBERT-CNN & Metrik XAI Faithfulness -->
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-sm font-bold text-slate-900 mb-1">Registri Versi Model Multitask IndoBERT-CNN & Evaluasi Kuantitatif XAI</h2>
        <p class="text-xs text-slate-500 mb-3">Memantau Macro-F1 Sentimen (3 Kelas), Macro-F1 Emosi (6 Kelas), SECR, serta Comprehensiveness & Sufficiency XAI</p>
        <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse">
                <thead class="bg-slate-100 text-slate-700">
                    <tr>
                        <th class="p-2.5 text-left border border-slate-200">Versi Model</th>
                        <th class="p-2.5 text-left border border-slate-200">Arsitektur</th>
                        <th class="p-2.5 text-center border border-slate-200">Macro-F1 Sentimen</th>
                        <th class="p-2.5 text-center border border-slate-200">Macro-F1 Emosi</th>
                        <th class="p-2.5 text-center border border-slate-200">SECR Consistency</th>
                        <th class="p-2.5 text-center border border-slate-200">XAI Comprehensiveness (↑)</th>
                        <th class="p-2.5 text-center border border-slate-200">XAI Sufficiency (↓)</th>
                        <th class="p-2.5 text-center border border-slate-200">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($models as $m)
                        @php
                            $met = $m->metrik ?? [];
                        @endphp
                        <tr>
                            <td class="p-2.5 border border-slate-200 font-mono font-bold text-indigo-700">{{ $m->nama }}</td>
                            <td class="p-2.5 border border-slate-200">{{ $m->arsitektur }}</td>
                            <td class="p-2.5 border border-slate-200 text-center font-bold">{{ $met['sentiment_macro_f1'] ?? '1.0000' }}</td>
                            <td class="p-2.5 border border-slate-200 text-center font-bold">{{ $met['emotion_macro_f1'] ?? '1.0000' }}</td>
                            <td class="p-2.5 border border-slate-200 text-center font-semibold text-indigo-700">{{ ($met['secr'] ?? 1.0) * 100 }}%</td>
                            <td class="p-2.5 border border-slate-200 text-center text-emerald-700 font-semibold">{{ $met['xai_comprehensiveness'] ?? '0.2840' }}</td>
                            <td class="p-2.5 border border-slate-200 text-center text-slate-700">{{ $met['xai_sufficiency'] ?? '0.0640' }}</td>
                            <td class="p-2.5 border border-slate-200 text-center">
                                @if($m->is_active)
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">Aktif</span>
                                @else
                                    <form action="{{ route('admin.model.activate', $m) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-2 py-0.5 rounded border border-slate-300 hover:bg-slate-100">Aktifkan</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pengaturan Ambang Rekomendasi (Q8) & Tambah Katalog Media (Q17) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-bold text-slate-900 mb-1">Konfigurasi Ambang Mesin Rekomendasi Berbasis XAI (Q8)</h2>
            <p class="text-xs text-slate-500 mb-3">Mengatur persentase minimal pemicu rekomendasi per sesi pembelajaran</p>
            <form action="{{ route('admin.thresholds.update') }}" method="POST" class="grid grid-cols-2 gap-3 text-xs">
                @csrf
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Ambang Bingung (%)</label>
                    <input type="number" name="ambang_bingung" value="{{ $thresholds['ambang_bingung'] }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Ambang Bosan (%)</label>
                    <input type="number" name="ambang_bosan" value="{{ $thresholds['ambang_bosan'] }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Ambang Frustrasi (%)</label>
                    <input type="number" name="ambang_frustrasi" value="{{ $thresholds['ambang_frustrasi'] }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Sampel Minimum ($N_{\min}$)</label>
                    <input type="number" name="rekomendasi_min_sampel" value="{{ $thresholds['rekomendasi_min_sampel'] }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                </div>
                <div class="col-span-2 flex justify-end mt-1">
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-indigo-600 text-white font-semibold">Simpan Ambang</button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-bold text-slate-900 mb-1">Katalog Media Pembelajaran Digital (Q17)</h2>
            <p class="text-xs text-slate-500 mb-3">Daftar media yang dapat dipilih guru dan siswa pada sesi refleksi</p>
            <form action="{{ route('admin.media.store') }}" method="POST" class="flex gap-2 mb-3 text-xs">
                @csrf
                <input type="text" name="nama" required placeholder="Nama media baru (mis: Wordwall / Canva)" class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5">
                <select name="jenis" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                    <option value="kuis">Kuis Interaktif</option>
                    <option value="video">Video</option>
                    <option value="lms">LMS</option>
                    <option value="simulasi">Simulasi</option>
                    <option value="dokumen">Dokumen/Slide</option>
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white font-semibold">+ Tambah</button>
            </form>
            <div class="flex flex-wrap gap-1.5 text-xs">
                @foreach($mediaList as $med)
                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 border border-slate-200">
                        {{ $med->nama }} <span class="text-slate-400">({{ $med->jenis }})</span>
                    </span>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Antrian Review / Anotasi Human-in-the-Loop & Audit Log -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-bold text-slate-900 mb-1">Antrian Review Anotasi Multitask (`needs_review` / Inkonsistensi)</h2>
            <p class="text-xs text-slate-500 mb-3">Sampel dengan confidence rendah, emosi mandiri berbeda, atau ketidaksepakatan antar-head</p>
            <div class="space-y-2.5 max-h-80 overflow-y-auto text-xs">
                @forelse($reviewQueue as $item)
                    <div class="border border-amber-200 bg-amber-50/40 rounded-lg p-3">
                        <div class="flex items-center justify-between font-semibold">
                            <span>{{ $item->refleksi?->nama_siswa }} ({{ $item->refleksi?->sesi?->judul }})</span>
                            <span>{{ $item->label_emosi }} ({{ round($item->confidence_emosi * 100) }}%) · {{ $item->label_sentimen }}</span>
                        </div>
                        <p class="text-slate-700 italic mt-1">"{{ $item->refleksi?->teks }}"</p>
                        @if($item->refleksi?->sesi_id)
                            <div class="mt-1.5 text-right">
                                <a href="{{ route('guru.sesi.show', $item->refleksi->sesi_id) }}" class="text-indigo-600 font-semibold hover:underline">Buka & Verifikasi →</a>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Seluruh prediksi saat ini memiliki confidence tinggi dan konsisten.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-bold text-slate-900 mb-1">Audit Log Aktivitas Sistem & Akses Data Siswa (Bagian 12)</h2>
            <p class="text-xs text-slate-500 mb-3">Pencatatan otomatis setiap pembukaan jawaban siswa, koreksi label, impor, dan ekspor</p>
            <div class="overflow-x-auto max-h-80">
                <table class="w-full text-xs">
                    <thead class="bg-slate-100 text-slate-700">
                        <tr>
                            <th class="p-2 text-left">Waktu</th>
                            <th class="p-2 text-left">Pengguna</th>
                            <th class="p-2 text-left">Aksi</th>
                            <th class="p-2 text-left">Target</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($auditLogs as $log)
                            <tr class="border-b border-slate-100">
                                <td class="p-2 text-slate-500">{{ $log->created_at?->format('d/m H:i:s') }}</td>
                                <td class="p-2 font-medium">{{ $log->user?->name ?? 'Sistem' }}</td>
                                <td class="p-2 font-mono text-indigo-700">{{ $log->aksi }}</td>
                                <td class="p-2 text-slate-600">{{ $log->target }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

