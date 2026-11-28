<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\MediaPembelajaran;
use App\Models\ModelVersi;
use App\Models\Pengaturan;
use App\Models\Prediksi;
use App\Models\Refleksi;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $models = ModelVersi::latest()->get();
        $activeModel = $models->firstWhere('is_active', true) ?? $models->first();

        $reviewQueue = Prediksi::with(['refleksi.sesi.kelas', 'refleksi.murid', 'refleksi.mediaUtama'])
            ->where(function ($q) {
                $q->where('needs_review', true)
                    ->orWhere('is_consistent', false);
            })
            ->latest()
            ->take(25)
            ->get();

        $kelasList = Kelas::withCount('murid')->get();
        $mapelList = MataPelajaran::all();
        $mediaList = MediaPembelajaran::all();
        $usersCount = [
            'admin' => User::where('role', 'admin')->count(),
            'guru' => User::where('role', 'guru')->count(),
            'murid' => User::where('role', 'murid')->count(),
        ];

        $thresholds = [
            'ambang_bingung' => Pengaturan::getValue('ambang_bingung', 30),
            'ambang_bosan' => Pengaturan::getValue('ambang_bosan', 30),
            'ambang_frustrasi' => Pengaturan::getValue('ambang_frustrasi', 20),
            'rekomendasi_min_sampel' => Pengaturan::getValue('rekomendasi_min_sampel', 3),
        ];

        $auditLogs = AuditLog::with('user')->latest()->take(25)->get();
        $usersList = User::with('kelas')->orderBy('role')->orderBy('name')->get();

        return view('admin.dashboard', compact(
            'models',
            'activeModel',
            'reviewQueue',
            'kelasList',
            'mapelList',
            'mediaList',
            'usersCount',
            'usersList',
            'thresholds',
            'auditLogs'
        ));
    }

    public function updateThresholds(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ambang_bingung' => ['required', 'numeric', 'min:5', 'max:90'],
            'ambang_bosan' => ['required', 'numeric', 'min:5', 'max:90'],
            'ambang_frustrasi' => ['required', 'numeric', 'min:5', 'max:90'],
            'rekomendasi_min_sampel' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        foreach ($data as $key => $val) {
            Pengaturan::updateOrCreate(['key' => $key], ['value' => (string) $val]);
        }

        AuditLog::record(Auth::id(), 'ubah_ambang_rekomendasi', 'pengaturan', $data);

        return back()->with('status', 'Ambang batas mesin rekomendasi berbasis XAI berhasil diperbarui.');
    }

    public function storeMedia(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'jenis' => ['required', 'string', 'max:50'],
        ]);

        $media = MediaPembelajaran::create([
            'nama' => $data['nama'],
            'jenis' => $data['jenis'],
            'is_active' => true,
        ]);

        AuditLog::record(Auth::id(), 'tambah_media_pembelajaran', 'media_pembelajaran:' . $media->id, $data);

        return back()->with('status', "Media pembelajaran '{$media->nama}' berhasil ditambahkan.");
    }

    public function activateModel(ModelVersi $model): RedirectResponse
    {
        ModelVersi::query()->update(['is_active' => false]);
        $model->update(['is_active' => true]);

        AuditLog::record(Auth::id(), 'aktifkan_versi_model_mtl', 'model_versi:' . $model->id, [
            'nama' => $model->nama,
        ]);

        return back()->with('status', "Model '{$model->nama}' telah diaktifkan sebagai mesin inferensi utama.");
    }

    public function exportAnonymizedDataset(): StreamedResponse
    {
        $refleksis = Refleksi::with(['prediksi', 'anotasi'])
            ->where('consent_penelitian', true)
            ->get();

        AuditLog::record(Auth::id(), 'ekspor_dataset_anonim_multitask', 'refleksi', [
            'total_rows' => $refleksis->count(),
        ]);

        $fileName = 'Dataset_Gold_Multitask_Anonim_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($refleksis) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'anonymous_id',
                'text',
                'label_emotion',
                'label_sentiment',
                'aspect_interaction',
                'source',
                'label_status',
                'xai_top_trigger',
            ]);

            foreach ($refleksis as $r) {
                $latestAnotasi = $r->anotasi->last();
                $emo = $latestAnotasi?->label_emosi ?? $r->prediksi?->label_emosi ?? $r->emosi_mandiri ?? 'Netral';
                $sent = $latestAnotasi?->label_sentimen ?? $r->prediksi?->label_sentimen ?? (Refleksi::EMOTION_TO_SENTIMENT[$emo] ?? 'Netral');
                $status = $latestAnotasi ? 'verified_gold' : 'auto_predicted';
                $topTrigger = $r->prediksi?->frasa_pemicu['emotion'][0]['text'] ?? '';

                fputcsv($out, [
                    substr(hash('sha256', 'refl_' . $r->id), 0, 10),
                    $r->teks,
                    $emo,
                    $sent,
                    $r->dimensi_interaksi,
                    $r->sumber,
                    $status,
                    $topTrigger,
                ]);
            }
            fclose($out);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

