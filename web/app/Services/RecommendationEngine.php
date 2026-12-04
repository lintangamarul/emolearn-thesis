<?php

namespace App\Services;

use App\Models\Pengaturan;
use App\Models\Rekomendasi;
use App\Models\SesiRefleksi;

class RecommendationEngine
{
    /**
     * Mengevaluasi aturan rekomendasi berbasis Control-Value Theory + 4 Dimensi Interaksi + Bukti XAI (Bagian 11.3).
     */
    public function evaluateForSession(SesiRefleksi $sesi): array
    {
        $refleksis = $sesi->refleksi()->with(['prediksi', 'mediaUtama'])->get();
        $withPred = $refleksis->filter(fn ($r) => $r->prediksi && $r->prediksi->status === 'done');
        $total = $withPred->count();

        $minSamples = (int) Pengaturan::getValue('rekomendasi_min_sampel', 5);
        if ($total < $minSamples) {
            return [];
        }

        $threshBingung = (float) Pengaturan::getValue('ambang_bingung', 30);
        $threshBosan = (float) Pengaturan::getValue('ambang_bosan', 30);
        $threshFrustrasi = (float) Pengaturan::getValue('ambang_frustrasi', 20);

        $emoCounts = [
            'Senang' => 0, 'Antusias' => 0, 'Netral' => 0,
            'Bingung' => 0, 'Bosan' => 0, 'Frustrasi' => 0,
        ];
        $sentCounts = ['Positif' => 0, 'Netral' => 0, 'Negatif' => 0];
        $negByDimensi = [
            'konten_materi' => 0,
            'antarmuka_ui' => 0,
            'sistem_teknis' => 0,
            'metode_interaksi' => 0,
        ];
        $xaiPhrasesByEmotion = [];
        $xaiPhrasesByDimensi = [];

        foreach ($withPred as $r) {
            $emo = $r->prediksi->label_emosi;
            $sent = $r->prediksi->label_sentimen;
            $dim = $r->dimensi_interaksi;

            if (isset($emoCounts[$emo])) {
                $emoCounts[$emo]++;
            }
            if (isset($sentCounts[$sent])) {
                $sentCounts[$sent]++;
            }
            if ($sent === 'Negatif' && isset($negByDimensi[$dim])) {
                $negByDimensi[$dim]++;
            }

            $triggers = $r->prediksi->frasa_pemicu['emotion'] ?? $r->prediksi->frasa_pemicu ?? [];
            foreach ($triggers as $t) {
                $txt = is_array($t) ? ($t['text'] ?? '') : (string) $t;
                if ($txt !== '') {
                    $xaiPhrasesByEmotion[$emo][$txt] = ($xaiPhrasesByEmotion[$emo][$txt] ?? 0) + 1;
                    $xaiPhrasesByDimensi[$dim][$txt] = ($xaiPhrasesByDimensi[$dim][$txt] ?? 0) + 1;
                }
            }
        }

        $pct = fn (int $c) => round(($c / $total) * 100, 1);
        $topPhrases = function (array $map, int $limit = 3): array {
            arsort($map);
            return array_slice(array_keys($map), 0, $limit);
        };

        // Hapus rekomendasi otomatis berstatus 'baru' pada sesi ini sebelum regenerasi
        Rekomendasi::where('sesi_id', $sesi->id)->where('status', 'baru')->delete();

        $created = [];

        // Aturan 1: Bingung >= ambang (Learner-Content Interaction)
        $pctBingung = $pct($emoCounts['Bingung']);
        if ($pctBingung >= $threshBingung) {
            $phrases = $topPhrases($xaiPhrasesByEmotion['Bingung'] ?? []);
            $phraseStr = ! empty($phrases) ? implode(', ', array_map(fn ($p) => "\"{$p}\"", $phrases)) : 'konsep materi';
            $created[] = Rekomendasi::create([
                'sesi_id' => $sesi->id,
                'dimensi_interaksi' => 'konten_materi',
                'tipe' => 'Perbaikan Konten & Scaffolding (Learner–Content)',
                'tujuan' => 'guru',
                'severity' => $pctBingung >= 45 ? 'tinggi' : 'sedang',
                'pesan' => "Sebanyak {$pctBingung}% siswa mengalami Bingung (dipicu frasa XAI: {$phraseStr}). Tambahkan contoh soal bertahap (worked example), glosarium istilah kunci, dan ulasan singkat di awal pertemuan berikutnya.",
                'bukti_xai' => [
                    'trigger_phrases' => $phrases,
                    'dominant_emotion' => 'Bingung',
                    'percentage' => $pctBingung,
                ],
                'dasar' => ['total_sampel' => $total, 'count' => $emoCounts['Bingung'], 'ambang' => $threshBingung],
                'status' => 'baru',
            ]);
        }

        // Aturan 2: Bosan >= ambang (Learner-Activity / Content)
        $pctBosan = $pct($emoCounts['Bosan']);
        if ($pctBosan >= $threshBosan) {
            $phrases = $topPhrases($xaiPhrasesByEmotion['Bosan'] ?? []);
            $phraseStr = ! empty($phrases) ? implode(', ', array_map(fn ($p) => "\"{$p}\"", $phrases)) : 'penyampaian satu arah';
            $created[] = Rekomendasi::create([
                'sesi_id' => $sesi->id,
                'dimensi_interaksi' => 'metode_interaksi',
                'tipe' => 'Variasi Metode & Interaktivitas (Learner–Activity)',
                'tujuan' => 'guru',
                'severity' => $pctBosan >= 45 ? 'tinggi' : 'sedang',
                'pesan' => "Terdeteksi {$pctBosan}% siswa mengalami Bosan (bukti XAI: {$phraseStr}). Pecah pemaparan menjadi segmen pendek (micro-learning) dan selipkan kuis interaktif atau diskusi kelompok.",
                'bukti_xai' => [
                    'trigger_phrases' => $phrases,
                    'dominant_emotion' => 'Bosan',
                    'percentage' => $pctBosan,
                ],
                'dasar' => ['total_sampel' => $total, 'count' => $emoCounts['Bosan'], 'ambang' => $threshBosan],
                'status' => 'baru',
            ]);
        }

        // Aturan 3: Frustrasi >= ambang (Learner-System / Beban Tugas)
        $pctFrustrasi = $pct($emoCounts['Frustrasi']);
        if ($pctFrustrasi >= $threshFrustrasi) {
            $phrases = $topPhrases($xaiPhrasesByEmotion['Frustrasi'] ?? []);
            $phraseStr = ! empty($phrases) ? implode(', ', array_map(fn ($p) => "\"{$p}\"", $phrases)) : 'kendala teknis/waktu';
            $isTeknis = ($negByDimensi['sistem_teknis'] >= $negByDimensi['antarmuka_ui']);
            $created[] = Rekomendasi::create([
                'sesi_id' => $sesi->id,
                'dimensi_interaksi' => $isTeknis ? 'sistem_teknis' : 'antarmuka_ui',
                'tipe' => 'Mitigasi Kendala Teknis & Antarmuka (Learner–System/UI)',
                'tujuan' => $isTeknis ? 'admin' : 'pengembang',
                'severity' => 'tinggi',
                'pesan' => "Peringatan: {$pctFrustrasi}% siswa mengalami Frustrasi (frasa pemicu XAI: {$phraseStr}). Periksa kestabilan aplikasi/jaringan, fitur auto-save, responsivitas tombol di ponsel, dan berikan toleransi batas waktu pengumpulan.",
                'bukti_xai' => [
                    'trigger_phrases' => $phrases,
                    'dominant_emotion' => 'Frustrasi',
                    'percentage' => $pctFrustrasi,
                ],
                'dasar' => ['total_sampel' => $total, 'count' => $emoCounts['Frustrasi'], 'ambang' => $threshFrustrasi],
                'status' => 'baru',
            ]);
        }

        // Aturan 4: Dimensi Antarmuka UI bermasalah
        $pctNegUi = $pct($negByDimensi['antarmuka_ui']);
        if ($pctNegUi >= 25 && $pctFrustrasi < $threshFrustrasi) {
            $phrases = $topPhrases($xaiPhrasesByDimensi['antarmuka_ui'] ?? []);
            $created[] = Rekomendasi::create([
                'sesi_id' => $sesi->id,
                'dimensi_interaksi' => 'antarmuka_ui',
                'tipe' => 'Perbaikan Ergonomi Antarmuka UI (Learner–Interface)',
                'tujuan' => 'pengembang',
                'severity' => 'sedang',
                'pesan' => "Sebanyak {$pctNegUi}% respons negatif berfokus pada Dimensi Antarmuka UI. Sederhanakan tata letak navigasi dan pastikan tombol/teks nyaman diakses melalui layar ponsel siswa.",
                'bukti_xai' => [
                    'trigger_phrases' => $phrases,
                    'dominant_emotion' => 'Negatif-UI',
                    'percentage' => $pctNegUi,
                ],
                'dasar' => ['total_sampel' => $total, 'count' => $negByDimensi['antarmuka_ui']],
                'status' => 'baru',
            ]);
        }

        // Aturan 5: Praktik Baik jika Sentimen Positif (Senang + Antusias) >= 60%
        $pctPositif = $pct($sentCounts['Positif']);
        if ($pctPositif >= 60) {
            $phrases = array_merge(
                $topPhrases($xaiPhrasesByEmotion['Antusias'] ?? [], 2),
                $topPhrases($xaiPhrasesByEmotion['Senang'] ?? [], 2)
            );
            $phraseStr = ! empty($phrases) ? implode(', ', array_map(fn ($p) => "\"{$p}\"", array_slice($phrases, 0, 3))) : 'interaksi belajar kondusif';
            $created[] = Rekomendasi::create([
                'sesi_id' => $sesi->id,
                'dimensi_interaksi' => 'metode_interaksi',
                'tipe' => 'Praktik Baik Interaksi Pembelajaran Digital',
                'tujuan' => 'guru',
                'severity' => 'info',
                'pesan' => "Sangat Baik! {$pctPositif}% siswa menunjukkan Sentimen Positif (Senang/Antusias) dengan pemicu XAI: {$phraseStr}. Pertahankan pola media dan metode interaksi ini untuk bab selanjutnya.",
                'bukti_xai' => [
                    'trigger_phrases' => array_slice($phrases, 0, 3),
                    'dominant_emotion' => 'Positif (Senang & Antusias)',
                    'percentage' => $pctPositif,
                ],
                'dasar' => ['total_sampel' => $total, 'count' => $sentCounts['Positif']],
                'status' => 'baru',
            ]);
        }

        // Aturan 6 (Tabel 3.9 Bab 3): Skala pemahaman < 3 namun sentimen positif (illusion of competence)
        $lowUnderstandPositiveCount = $withPred->filter(
            fn ($r) => $r->skala_paham < 3 && $r->prediksi->label_sentimen === 'Positif'
        )->count();
        if ($lowUnderstandPositiveCount >= 2 || ($total > 0 && ($lowUnderstandPositiveCount / $total) >= 0.20)) {
            $pctMismatch = $pct($lowUnderstandPositiveCount);
            $created[] = Rekomendasi::create([
                'sesi_id' => $sesi->id,
                'dimensi_interaksi' => 'konten_materi',
                'tipe' => 'Validasi Pemahaman vs Perasaan Positif',
                'tujuan' => 'guru',
                'severity' => 'sedang',
                'pesan' => "Terdapat {$lowUnderstandPositiveCount} siswa ({$pctMismatch}%) dengan sentimen positif namun tingkat pemahaman masih rendah (< 3). Periksa kemungkinan ketidaksesuaian antara kesenangan memakai media dan penguasaan konsep inti melalui kuis diagnostik singkat.",
                'bukti_xai' => [
                    'trigger_phrases' => ['pemahaman < 3', 'sentimen positif'],
                    'dominant_emotion' => 'Positif (Pemahaman Rendah)',
                    'percentage' => $pctMismatch,
                ],
                'dasar' => ['total_sampel' => $total, 'count' => $lowUnderstandPositiveCount],
                'status' => 'baru',
            ]);
        }

        return $created;
    }
}

