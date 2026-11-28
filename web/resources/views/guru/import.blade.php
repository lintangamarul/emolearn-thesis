@extends('layouts.app', ['title' => 'Impor CSV Google Forms — EmoLearn'])

@section('page_title', 'Impor CSV Google Forms')
@section('breadcrumb')
    <a href="{{ route('guru.dashboard') }}" class="hover:text-indigo-600">Dashboard Analitik</a>
    <span>/</span>
    <span class="text-slate-700 font-medium">Impor CSV</span>
@endsection

@section('content')
<div class="space-y-6">
    <!-- Header Info -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-slate-900">Impor Refleksi dari Google Forms / LMS (CSV)</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Unggah berkas CSV hasil ekspor formulir kelas, sesuaikan pemetaan kolom, lalu jalankan analisis sentimen, emosi, dan bukti frasa otomatis.
            </p>
        </div>
        <a href="{{ route('guru.dashboard') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 whitespace-nowrap">
            ← Kembali ke Dashboard
        </a>
    </div>

    <!-- Step 1: Upload CSV -->
    <section class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="flex items-center gap-2.5 mb-4">
            <span class="w-6 h-6 rounded-full bg-indigo-600 text-white text-xs font-bold flex items-center justify-center">1</span>
            <h2 class="text-sm font-bold text-slate-900">Pilih Sesi Tujuan & Unggah Berkas CSV</h2>
        </div>

        <form action="{{ route('guru.import.preview') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Sesi Refleksi Tujuan <span class="text-rose-600">*</span></label>
                <select name="sesi_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm bg-white focus:border-indigo-500 focus:outline-none">
                    @foreach($sesiList as $s)
                        <option value="{{ $s->id }}" @selected(($selectedSesiId ?? null) == $s->id)>
                            {{ $s->judul }} ({{ $s->kelas?->nama }} · {{ $s->mapel?->nama }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Berkas CSV (.csv) <span class="text-rose-600">*</span></label>
                <input type="file" name="csv_file" accept=".csv,.txt" required
                       class="w-full rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white file:mr-3 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:font-semibold">
            </div>

            <div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 px-4 rounded-xl text-xs sm:text-sm transition">
                    Baca & Pratinjau Kolom →
                </button>
            </div>
        </form>
    </section>

    <!-- Step 2: Dynamic Column Mapping & Preview -->
    @if($previewData)
        <section class="bg-white rounded-2xl border border-indigo-200 p-5 space-y-5 shadow-sm">
            <div class="border-b border-slate-200 pb-3 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-indigo-600 text-white text-xs font-bold flex items-center justify-center">2</span>
                    <div>
                        <h2 class="text-sm font-bold text-indigo-950">Pemetaan Kolom Dinamis</h2>
                        <p class="text-xs text-slate-500">
                            Berkas: <strong class="text-slate-700">{{ $uploadedFileName }}</strong> · Terdeteksi <strong class="font-mono text-slate-800">{{ $previewData['total_rows'] }}</strong> baris (pemisah <code class="font-mono bg-slate-100 px-1 rounded">{{ $previewData['delimiter'] }}</code>).
                        </p>
                    </div>
                </div>
            </div>

            <form action="{{ route('guru.import.process') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="sesi_id" value="{{ $selectedSesiId }}">
                <input type="hidden" name="file_name" value="{{ $uploadedFileName }}">
                <input type="hidden" name="raw_csv_base64" value="{{ $rawCsvBase64 }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                    <div>
                        <label class="block font-bold text-slate-800 mb-1.5">Kolom Teks Refleksi (Wajib) <span class="text-rose-600">*</span></label>
                        <select name="map_teks" required class="w-full rounded-xl border border-indigo-300 px-3 py-2 bg-indigo-50/40 font-semibold">
                            @foreach($previewData['headers'] as $h)
                                <option value="{{ $h }}" @selected(($previewData['suggested_mapping']['teks'] ?? '') === $h)>{{ $h }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Kolom Nama / Email / NIS</label>
                        <select name="map_nama_atau_email" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                            <option value="">-- Otomatis / Anonim --</option>
                            @foreach($previewData['headers'] as $h)
                                <option value="{{ $h }}" @selected(($previewData['suggested_mapping']['nama_atau_email'] ?? '') === $h)>{{ $h }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Kolom Media Pembelajaran</label>
                        <select name="map_media" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                            <option value="">-- Gunakan Default Sesi --</option>
                            @foreach($previewData['headers'] as $h)
                                <option value="{{ $h }}" @selected(($previewData['suggested_mapping']['media'] ?? '') === $h)>{{ $h }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Kolom Dimensi Interaksi</label>
                        <select name="map_dimensi_interaksi" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                            <option value="">-- Default (Materi) --</option>
                            @foreach($previewData['headers'] as $h)
                                <option value="{{ $h }}" @selected(($previewData['suggested_mapping']['dimensi_interaksi'] ?? '') === $h)>{{ $h }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Tabel Pratinjau 5 Baris -->
                <div class="overflow-x-auto border border-slate-200 rounded-xl">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-50 text-slate-700">
                            <tr>
                                @foreach($previewData['headers'] as $h)
                                    <th class="p-2.5 text-left border-b border-slate-200 font-bold whitespace-nowrap">{{ $h }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($previewData['rows'] as $row)
                                <tr>
                                    @foreach($previewData['headers'] as $h)
                                        <td class="p-2.5 text-slate-600">{{ \Illuminate\Support\Str::limit($row[$h] ?? '', 80) }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold shadow-xs transition">
                        ✓ Proses Impor & Jalankan Analisis Otomatis
                    </button>
                </div>
            </form>
        </section>
    @endif

    <!-- Riwayat Batch Impor -->
    <section class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Riwayat Impor CSV</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-600 border-y border-slate-200">
                    <tr>
                        <th class="p-2.5 text-left font-bold">Waktu</th>
                        <th class="p-2.5 text-left font-bold">Nama Berkas</th>
                        <th class="p-2.5 text-left font-bold">Sesi Tujuan</th>
                        <th class="p-2.5 text-center font-bold">Total</th>
                        <th class="p-2.5 text-center font-bold">Valid</th>
                        <th class="p-2.5 text-center font-bold">Galat</th>
                        <th class="p-2.5 text-left font-bold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($riwayatBatch as $b)
                        <tr class="hover:bg-slate-50/70">
                            <td class="p-2.5 text-slate-500 font-mono whitespace-nowrap">{{ $b->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="p-2.5 font-semibold text-slate-800">{{ $b->nama_file }}</td>
                            <td class="p-2.5 text-slate-700">{{ $b->sesi?->judul }}</td>
                            <td class="p-2.5 text-center font-mono">{{ $b->total_baris }}</td>
                            <td class="p-2.5 text-center font-mono font-bold text-emerald-700">{{ $b->baris_valid }}</td>
                            <td class="p-2.5 text-center font-mono text-rose-600">{{ $b->baris_galat }}</td>
                            <td class="p-2.5">
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold">
                                    {{ ucfirst($b->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-6 text-center text-slate-400">Belum ada riwayat impor berkas CSV.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
