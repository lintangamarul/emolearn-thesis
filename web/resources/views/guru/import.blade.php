@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Impor CSV Google Forms / LMS (Dynamic Column Mapper — Q10 & Q14)</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Unggah berkas CSV hasil ekspor Google Forms; petakan kolom secara fleksibel, lalu jalankan analisis Multitask IndoBERT-CNN + Explainable AI (XAI).
            </p>
        </div>
        <a href="{{ route('guru.dashboard') }}" class="text-xs font-semibold text-indigo-600 hover:underline">← Kembali ke Dashboard</a>
    </div>

    <!-- Step 1: Upload CSV -->
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-sm font-bold text-slate-800 mb-3">Langkah 1: Pilih Sesi Tujuan & Unggah Berkas CSV</h2>
        <form action="{{ route('guru.import.preview') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Sesi Refleksi Tujuan *</label>
                <select name="sesi_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                    @foreach($sesiList as $s)
                        <option value="{{ $s->id }}" @selected(($selectedSesiId ?? null) == $s->id)>
                            {{ $s->judul }} ({{ $s->kelas?->nama }} - {{ $s->mapel?->nama }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Berkas CSV Google Forms / Dataset (.csv) *</label>
                <input type="file" name="csv_file" accept=".csv,.txt" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
            </div>

            <div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg text-xs">
                    Baca & Pratinjau Kolom CSV →
                </button>
            </div>
        </form>
    </div>

    <!-- Step 2: Dynamic Column Mapping & Preview (Muncul setelah upload) -->
    @if($previewData)
        <div class="bg-white rounded-xl border border-indigo-200 p-5 space-y-5 shadow-sm">
            <div class="border-b border-slate-200 pb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-indigo-900">Langkah 2: Pemetaan Kolom Dinamis (Dynamic Column Mapping)</h2>
                    <p class="text-xs text-slate-500">
                        Berkas: <strong>{{ $uploadedFileName }}</strong> · Terdeteksi <strong>{{ $previewData['total_rows'] }}</strong> baris data (pemisah <code>{{ $previewData['delimiter'] }}</code>).
                    </p>
                </div>
            </div>

            <form action="{{ route('guru.import.process') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="sesi_id" value="{{ $selectedSesiId }}">
                <input type="hidden" name="file_name" value="{{ $uploadedFileName }}">
                <input type="hidden" name="raw_csv_base64" value="{{ $rawCsvBase64 }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                    <div>
                        <label class="block font-bold text-slate-800 mb-1">Kolom Teks Refleksi (Wajib) *</label>
                        <select name="map_teks" required class="w-full rounded-lg border border-indigo-300 px-2.5 py-2 bg-indigo-50/40 font-semibold">
                            @foreach($previewData['headers'] as $h)
                                <option value="{{ $h }}" @selected(($previewData['suggested_mapping']['teks'] ?? '') === $h)>{{ $h }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Kolom Nama / Email / NIS (Opsional)</label>
                        <select name="map_nama_atau_email" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                            <option value="">-- Otomatis / Anonim --</option>
                            @foreach($previewData['headers'] as $h)
                                <option value="{{ $h }}" @selected(($previewData['suggested_mapping']['nama_atau_email'] ?? '') === $h)>{{ $h }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Kolom Media Pembelajaran (Opsional)</label>
                        <select name="map_media" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                            <option value="">-- Gunakan Default Sesi --</option>
                            @foreach($previewData['headers'] as $h)
                                <option value="{{ $h }}" @selected(($previewData['suggested_mapping']['media'] ?? '') === $h)>{{ $h }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Kolom Dimensi Interaksi / Aspek (Opsional)</label>
                        <select name="map_dimensi_interaksi" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                            <option value="">-- Default (Konten Materi) --</option>
                            @foreach($previewData['headers'] as $h)
                                <option value="{{ $h }}" @selected(($previewData['suggested_mapping']['dimensi_interaksi'] ?? '') === $h)>{{ $h }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Tabel Pratinjau 5 Baris Pertama -->
                <div class="overflow-x-auto border border-slate-200 rounded-lg">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-100 text-slate-700">
                            <tr>
                                @foreach($previewData['headers'] as $h)
                                    <th class="p-2 text-left border-b border-slate-200">{{ $h }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($previewData['rows'] as $row)
                                <tr class="border-b border-slate-100">
                                    @foreach($previewData['headers'] as $h)
                                        <td class="p-2 text-slate-600">{{ \Illuminate\Support\Str::limit($row[$h] ?? '', 80) }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                        ✓ Proses Impor & Jalankan Prediksi Multitask IndoBERT-CNN + XAI
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- Riwayat Batch Impor -->
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-sm font-bold text-slate-800 mb-3">Riwayat Batch Impor CSV</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-100 text-slate-700">
                    <tr>
                        <th class="p-2 text-left">Waktu</th>
                        <th class="p-2 text-left">Nama File</th>
                        <th class="p-2 text-left">Sesi Tujuan</th>
                        <th class="p-2 text-center">Total Baris</th>
                        <th class="p-2 text-center">Valid</th>
                        <th class="p-2 text-center">Galat</th>
                        <th class="p-2 text-left">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($riwayatBatch as $b)
                        <tr class="border-b border-slate-100">
                            <td class="p-2 text-slate-500">{{ $b->created_at?->format('d M Y H:i') }}</td>
                            <td class="p-2 font-medium text-slate-800">{{ $b->nama_file }}</td>
                            <td class="p-2 text-slate-700">{{ $b->sesi?->judul }}</td>
                            <td class="p-2 text-center">{{ $b->total_baris }}</td>
                            <td class="p-2 text-center font-bold text-emerald-700">{{ $b->baris_valid }}</td>
                            <td class="p-2 text-center text-rose-600">{{ $b->baris_galat }}</td>
                            <td class="p-2"><span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">{{ $b->status }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-4 text-center text-slate-400">Belum ada riwayat impor CSV.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

