<?php

namespace App\Http\Controllers;

use App\Models\Anotasi;
use App\Models\AuditLog;
use App\Models\ImporBatch;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\MediaPembelajaran;
use App\Models\ModelVersi;
use App\Models\Refleksi;
use App\Models\Rekomendasi;
use App\Models\SesiRefleksi;
use App\Services\AggregateService;
use App\Services\GoogleFormsImportService;
use App\Services\MlClient;
use App\Services\RecommendationEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuruController extends Controller
{
    protected function authorizeSessionAccess(SesiRefleksi $sesi): void
    {
        $user = Auth::user();
        if (! $user->isAdmin() && (int) $sesi->guru_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki izin mengakses sesi refleksi guru lain.');
        }
    }

    public function dashboard(Request $request, AggregateService $aggregateService): View
    {
        $user = Auth::user();
        $selectedSesiId = $request->query('sesi_id');

        $sesiQuery = SesiRefleksi::with(['kelas', 'mapel', 'opsiMedia'])
            ->withCount('refleksi')
            ->latest();

        if (! $user->isAdmin()) {
            $sesiQuery->where('guru_id', $user->id);
        }

        $sesiList = $sesiQuery->get();
        $allowedSesiIds = $sesiList->pluck('id')->all();

        $refleksiQuery = Refleksi::with(['sesi.kelas', 'sesi.mapel', 'murid', 'mediaUtama', 'prediksi'])
            ->whereIn('sesi_id', $allowedSesiIds)
            ->latest('submitted_at');

        if ($selectedSesiId && in_array((int) $selectedSesiId, $allowedSesiIds, true)) {
            $refleksiQuery->where('sesi_id', (int) $selectedSesiId);
        } elseif ($selectedSesiId) {
            $selectedSesiId = null;
        }

        $refleksis = $refleksiQuery->get();
        $summary = $aggregateService->summarizeReflections($refleksis);

        $rekomendasis = Rekomendasi::with(['sesi.kelas', 'sesi.mapel', 'media'])
            ->whereIn('sesi_id', $allowedSesiIds)
            ->when($selectedSesiId, fn ($q) => $q->where('sesi_id', (int) $selectedSesiId))
            ->latest()
            ->get();

        $activeModel = ModelVersi::where('is_active', true)->first() ?? ModelVersi::first();
        $kelasList = Kelas::all();
        $mapelList = MataPelajaran::all();
        $mediaList = MediaPembelajaran::where('is_active', true)->get();

        return view('guru.dashboard', [
            'sesiList' => $sesiList,
            'selectedSesiId' => $selectedSesiId,
            'refleksis' => $refleksis,
            'summary' => $summary,
            'rekomendasis' => $rekomendasis,
            'activeModel' => $activeModel,
            'kelasList' => $kelasList,
            'mapelList' => $mapelList,
            'mediaList' => $mediaList,
            'dimensiLabels' => Refleksi::DIMENSI_LABELS,
            'emotions' => AggregateService::EMOTIONS,
            'sentiments' => AggregateService::SENTIMENTS,
        ]);
    }

    public function storeSession(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'topik' => ['nullable', 'string', 'max:150'],
            'kelas_id' => ['required', 'exists:kelas,id'],
            'mapel_id' => ['required', 'exists:mata_pelajaran,id'],
            'media_ids' => ['nullable', 'array'],
            'media_ids.*' => ['exists:media_pembelajaran,id'],
        ]);

        $sesi = SesiRefleksi::create([
            'guru_id' => Auth::id(),
            'kelas_id' => $data['kelas_id'],
            'mapel_id' => $data['mapel_id'],
            'topik' => $data['topik'] ?? null,
            'judul' => $data['judul'],
            'dibuka_pada' => now(),
            'status' => 'dibuka',
        ]);

        if (! empty($data['media_ids'])) {
            $sesi->opsiMedia()->sync($data['media_ids']);
        }

        AuditLog::record(Auth::id(), 'buat_sesi_refleksi', 'sesi_refleksi:' . $sesi->id, [
            'judul' => $sesi->judul,
        ]);

        return redirect()->route('guru.sesi.show', $sesi)
            ->with('status', 'Sesi refleksi interaksi pembelajaran berhasil dibuat.');
    }

    public function toggleSessionStatus(SesiRefleksi $sesi): RedirectResponse
    {
        $this->authorizeSessionAccess($sesi);
        $newStatus = $sesi->status === 'dibuka' ? 'ditutup' : 'dibuka';
        $sesi->update([
            'status' => $newStatus,
            'ditutup_pada' => $newStatus === 'ditutup' ? now() : null,
        ]);

        return back()->with('status', "Status sesi diubah menjadi '{$newStatus}'.");
    }

    public function showSession(
        SesiRefleksi $sesi,
        AggregateService $aggregateService,
        RecommendationEngine $recommendationEngine
    ): View {
        $this->authorizeSessionAccess($sesi);
        $sesi->load(['kelas', 'mapel', 'guru', 'opsiMedia']);
        $refleksis = $sesi->refleksi()
            ->with(['murid', 'mediaUtama', 'prediksi', 'anotasi.annotator'])
            ->latest('submitted_at')
            ->get();

        // Catat di audit_log saat guru membuka detail jawaban siswa (Q4)
        AuditLog::record(Auth::id(), 'lihat_detail_sesi_dan_jawaban_siswa', 'sesi_refleksi:' . $sesi->id, [
            'jumlah_refleksi' => $refleksis->count(),
        ]);

        if ($sesi->rekomendasi()->count() === 0 && $refleksis->count() >= 3) {
            $recommendationEngine->evaluateForSession($sesi);
        }

        $summary = $aggregateService->summarizeReflections($refleksis);
        $rekomendasis = $sesi->rekomendasi()->latest()->get();

        return view('guru.sesi_show', [
            'sesi' => $sesi,
            'refleksis' => $refleksis,
            'summary' => $summary,
            'rekomendasis' => $rekomendasis,
            'dimensiLabels' => Refleksi::DIMENSI_LABELS,
            'emotions' => AggregateService::EMOTIONS,
            'sentiments' => AggregateService::SENTIMENTS,
        ]);
    }

    public function correctPrediction(
        Request $request,
        Refleksi $refleksi,
        RecommendationEngine $recommendationEngine
    ): RedirectResponse {
        if ($refleksi->sesi) {
            $this->authorizeSessionAccess($refleksi->sesi);
        }

        $data = $request->validate([
            'label_emosi' => ['required', 'in:Senang,Antusias,Netral,Bingung,Bosan,Frustrasi'],
            'label_sentimen' => ['nullable', 'in:Positif,Netral,Negatif'],
            'frasa_rasional' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $sentimen = $data['label_sentimen'] ?: (Refleksi::EMOTION_TO_SENTIMENT[$data['label_emosi']] ?? 'Netral');
        $rasionalList = array_values(array_filter(array_map('trim', explode(',', (string) ($data['frasa_rasional'] ?? '')))));

        Anotasi::create([
            'refleksi_id' => $refleksi->id,
            'annotator_id' => Auth::id(),
            'label_emosi' => $data['label_emosi'],
            'label_sentimen' => $sentimen,
            'frasa_rasional' => $rasionalList,
            'catatan' => $data['catatan'] ?? 'Koreksi human-in-the-loop oleh guru/admin',
        ]);

        if ($refleksi->prediksi) {
            $mappedSent = Refleksi::EMOTION_TO_SENTIMENT[$data['label_emosi']] ?? 'Netral';
            $refleksi->prediksi->update([
                'label_emosi' => $data['label_emosi'],
                'label_sentimen' => $sentimen,
                'is_consistent' => ($sentimen === $mappedSent),
                'needs_review' => false,
            ]);
        }

        AuditLog::record(Auth::id(), 'koreksi_label_multitask', 'refleksi:' . $refleksi->id, [
            'label_emosi' => $data['label_emosi'],
            'label_sentimen' => $sentimen,
        ]);

        if ($refleksi->sesi) {
            $recommendationEngine->evaluateForSession($refleksi->sesi);
        }

        return back()->with('status', 'Koreksi label Emosi & Sentimen berhasil disimpan ke log anotasi.');
    }

    public function flagForReview(Refleksi $refleksi): RedirectResponse
    {
        if ($refleksi->sesi) {
            $this->authorizeSessionAccess($refleksi->sesi);
        }

        if ($refleksi->prediksi) {
            $newState = ! $refleksi->prediksi->needs_review;
            $refleksi->prediksi->update(['needs_review' => $newState]);

            AuditLog::record(Auth::id(), 'tandai_review_anotasi', 'refleksi:' . $refleksi->id, [
                'needs_review' => $newState,
            ]);

            $msg = $newState
                ? 'Respons siswa ditandai dan dikirim ke Antrian Review/Anotasi Admin.'
                : 'Tanda review pada respons siswa dibatalkan.';

            return back()->with('status', $msg);
        }

        return back()->with('status', 'Prediksi belum tersedia untuk ditandai.');
    }

    public function updateRecommendationStatus(Request $request, Rekomendasi $rekomendasi): RedirectResponse
    {
        if ($rekomendasi->sesi) {
            $this->authorizeSessionAccess($rekomendasi->sesi);
        }

        $data = $request->validate([
            'status' => ['required', 'in:baru,dibaca,ditindaklanjuti'],
        ]);

        $rekomendasi->update(['status' => $data['status']]);
        AuditLog::record(Auth::id(), 'ubah_status_rekomendasi', 'rekomendasi:' . $rekomendasi->id, [
            'status' => $data['status'],
        ]);

        return back()->with('status', 'Status rekomendasi berhasil diperbarui.');
    }

    public function exportSessionCsv(SesiRefleksi $sesi): StreamedResponse
    {
        $this->authorizeSessionAccess($sesi);
        $refleksis = $sesi->refleksi()->with(['murid', 'mediaUtama', 'prediksi'])->get();
        AuditLog::record(Auth::id(), 'ekspor_laporan_csv_sesi', 'sesi_refleksi:' . $sesi->id);

        $sanitizeFormula = function (?string $val): string {
            $str = (string) $val;
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
                return "'" . $str;
            }
            return $str;
        };

        $fileName = 'Laporan_XAI_Sesi_' . $sesi->id . '_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($refleksis, $sanitizeFormula) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'ID',
                'Nama Siswa',
                'Media Utama',
                'Dimensi Interaksi',
                'Teks Refleksi',
                'Skala Paham',
                'Skala Nyaman',
                'Prediksi Sentimen (3 Kelas)',
                'Confidence Sentimen',
                'Prediksi Emosi (6 Kelas)',
                'Confidence Emosi',
                'Konsisten (SECR)',
                'Frasa Pemicu XAI (CNN N-Gram)',
                'Ringkasan XAI',
            ]);

            foreach ($refleksis as $r) {
                $pred = $r->prediksi;
                $triggers = $pred?->frasa_pemicu['emotion'] ?? $pred?->frasa_pemicu ?? [];
                $triggerStr = implode('; ', array_map(fn ($t) => is_array($t) ? ($t['text'] ?? '') : (string) $t, $triggers));

                fputcsv($out, [
                    $r->id,
                    $sanitizeFormula($r->nama_siswa),
                    $sanitizeFormula($r->mediaUtama?->nama ?? '-'),
                    $r->dimensi_interaksi,
                    $sanitizeFormula($r->teks),
                    $r->skala_paham,
                    $r->skala_nyaman,
                    $pred?->label_sentimen ?? 'Pending',
                    $pred?->confidence_sentimen ?? 0,
                    $pred?->label_emosi ?? 'Pending',
                    $pred?->confidence_emosi ?? 0,
                    ($pred && $pred->is_consistent) ? 'Ya' : 'Tidak',
                    $sanitizeFormula($triggerStr),
                    $sanitizeFormula($pred?->xai_summary ?? ''),
                ]);
            }
            fclose($out);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function showImportForm(): View
    {
        $user = Auth::user();
        $sesiList = SesiRefleksi::with(['kelas', 'mapel'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('guru_id', $user->id))
            ->latest()
            ->get();
        $riwayatBatch = ImporBatch::with(['sesi', 'pengunggah'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('pengunggah_id', $user->id))
            ->latest()
            ->take(10)
            ->get();

        return view('guru.import', [
            'sesiList' => $sesiList,
            'riwayatBatch' => $riwayatBatch,
            'previewData' => null,
        ]);
    }

    public function previewImportCsv(Request $request, GoogleFormsImportService $importService): View
    {
        $request->validate([
            'sesi_id' => ['required', 'exists:sesi_refleksi,id'],
            'csv_file' => ['required', 'file', 'max:5120'],
        ]);

        $targetSesi = SesiRefleksi::findOrFail($request->input('sesi_id'));
        $this->authorizeSessionAccess($targetSesi);

        $file = $request->file('csv_file');
        $content = file_get_contents($file->getRealPath());
        $preview = $importService->parseCsvPreview($content, 5);

        $user = Auth::user();
        $sesiList = SesiRefleksi::with(['kelas', 'mapel'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('guru_id', $user->id))
            ->latest()
            ->get();
        $riwayatBatch = ImporBatch::with(['sesi', 'pengunggah'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('pengunggah_id', $user->id))
            ->latest()
            ->take(10)
            ->get();

        return view('guru.import', [
            'sesiList' => $sesiList,
            'riwayatBatch' => $riwayatBatch,
            'selectedSesiId' => (int) $request->input('sesi_id'),
            'uploadedFileName' => $file->getClientOriginalName(),
            'rawCsvBase64' => base64_encode($content),
            'previewData' => $preview,
        ]);
    }

    public function processImportCsv(Request $request, GoogleFormsImportService $importService): RedirectResponse
    {
        $data = $request->validate([
            'sesi_id' => ['required', 'exists:sesi_refleksi,id'],
            'file_name' => ['required', 'string'],
            'raw_csv_base64' => ['required', 'string'],
            'map_teks' => ['required', 'string'],
            'map_nama_atau_email' => ['nullable', 'string'],
            'map_media' => ['nullable', 'string'],
            'map_dimensi_interaksi' => ['nullable', 'string'],
            'map_skala_paham' => ['nullable', 'string'],
            'map_skala_nyaman' => ['nullable', 'string'],
            'map_emosi_mandiri' => ['nullable', 'string'],
        ]);

        $sesi = SesiRefleksi::findOrFail($data['sesi_id']);
        $this->authorizeSessionAccess($sesi);
        $csvContent = base64_decode($data['raw_csv_base64'], true) ?: '';

        $mapping = [
            'teks' => $data['map_teks'],
            'nama_atau_email' => $data['map_nama_atau_email'] ?? '',
            'media' => $data['map_media'] ?? '',
            'dimensi_interaksi' => $data['map_dimensi_interaksi'] ?? '',
            'skala_paham' => $data['map_skala_paham'] ?? '',
            'skala_nyaman' => $data['map_skala_nyaman'] ?? '',
            'emosi_mandiri' => $data['map_emosi_mandiri'] ?? '',
        ];

        $batch = $importService->importCsvToSession(
            $sesi,
            Auth::user(),
            $data['file_name'],
            $csvContent,
            $mapping
        );

        AuditLog::record(Auth::id(), 'impor_csv_google_forms', 'impor_batch:' . $batch->id, [
            'baris_valid' => $batch->baris_valid,
            'baris_galat' => $batch->baris_galat,
        ]);

        return redirect()->route('guru.sesi.show', $sesi)
            ->with('status', "Impor CSV selesai! {$batch->baris_valid} refleksi berhasil diimpor & dianalisis dengan Multitask IndoBERT-CNN + XAI.");
    }

    public function compareXaiAjax(Request $request, MlClient $mlClient): JsonResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:1000'],
        ]);

        $comparison = $mlClient->compareXaiMethods($data['text']);
        return response()->json($comparison);
    }
}

