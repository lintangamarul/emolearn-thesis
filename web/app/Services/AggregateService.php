<?php

namespace App\Services;

use App\Models\Refleksi;
use Illuminate\Support\Collection;

class AggregateService
{
    public const EMOTIONS = ['Senang', 'Antusias', 'Netral', 'Bingung', 'Bosan', 'Frustrasi'];
    public const SENTIMENTS = ['Positif', 'Netral', 'Negatif'];
    public const DIMENSIONS = ['konten_materi', 'antarmuka_ui', 'sistem_teknis', 'metode_interaksi'];

    /**
     * Menghitung statistik lengkap Multitask (Sentimen + Emosi + SECR),
     * Heatmap Dimensi Interaksi & Media, Frasa Pemicu XAI, dan Siswa Perlu Perhatian.
     */
    public function summarizeReflections(Collection $refleksis): array
    {
        $emotionCounts = array_fill_keys(self::EMOTIONS, 0);
        $sentimentCounts = array_fill_keys(self::SENTIMENTS, 0);
        $dimensionEmotionMatrix = [];
        foreach (self::DIMENSIONS as $dim) {
            $dimensionEmotionMatrix[$dim] = array_fill_keys(self::EMOTIONS, 0);
        }

        $mediaEmotionMatrix = [];
        $xaiTriggersByEmotion = array_fill_keys(self::EMOTIONS, []);
        $studentsNeedingAttention = [];
        $consistentCount = 0;
        $predictedCount = 0;

        foreach ($refleksis as $r) {
            $pred = $r->prediksi;
            if (! $pred || $pred->status !== 'done') {
                continue;
            }
            $predictedCount++;

            $emo = $pred->label_emosi;
            $sent = $pred->label_sentimen;
            $dim = $r->dimensi_interaksi;
            $mediaName = $r->mediaUtama?->nama ?? 'Lainnya';

            if (isset($emotionCounts[$emo])) {
                $emotionCounts[$emo]++;
            }
            if (isset($sentimentCounts[$sent])) {
                $sentimentCounts[$sent]++;
            }
            if (isset($dimensionEmotionMatrix[$dim][$emo])) {
                $dimensionEmotionMatrix[$dim][$emo]++;
            }

            if (! isset($mediaEmotionMatrix[$mediaName])) {
                $mediaEmotionMatrix[$mediaName] = array_fill_keys(self::EMOTIONS, 0);
            }
            if (isset($mediaEmotionMatrix[$mediaName][$emo])) {
                $mediaEmotionMatrix[$mediaName][$emo]++;
            }

            if ($pred->is_consistent) {
                $consistentCount++;
            }

            // Ekstrak frasa pemicu XAI (CNN N-Gram)
            $emoTriggers = $pred->frasa_pemicu['emotion'] ?? $pred->frasa_pemicu ?? [];
            $triggerTexts = [];
            foreach ($emoTriggers as $t) {
                $txt = is_array($t) ? ($t['text'] ?? '') : (string) $t;
                if ($txt !== '') {
                    $triggerTexts[] = $txt;
                    $xaiTriggersByEmotion[$emo][$txt] = ($xaiTriggersByEmotion[$emo][$txt] ?? 0) + 1;
                }
            }

            // Tandai siswa perlu perhatian bila Frustrasi, Bingung, atau Bosan dengan skala rendah
            if (in_array($emo, ['Frustrasi', 'Bingung', 'Bosan'], true)) {
                $studentsNeedingAttention[] = [
                    'refleksi_id' => $r->id,
                    'sesi_id' => $r->sesi_id,
                    'sesi_judul' => $r->sesi?->judul ?? '-',
                    'nama_siswa' => $r->nama_siswa,
                    'kelas' => $r->sesi?->kelas?->nama ?? '-',
                    'media' => $mediaName,
                    'dimensi_interaksi' => Refleksi::DIMENSI_LABELS[$dim] ?? $dim,
                    'dimensi_kode' => $dim,
                    'label_emosi' => $emo,
                    'confidence_emosi' => $pred->confidence_emosi,
                    'label_sentimen' => $sent,
                    'confidence_sentimen' => $pred->confidence_sentimen,
                    'skala_paham' => $r->skala_paham,
                    'skala_nyaman' => $r->skala_nyaman,
                    'teks' => $r->teks,
                    'trigger_phrases' => array_slice($triggerTexts, 0, 3),
                    'xai_tokens' => $pred->xai_token_attributions ?? [],
                    'xai_summary' => $pred->xai_summary,
                    'submitted_at' => $r->submitted_at,
                ];
            }
        }

        // Urutkan frasa XAI teratas per emosi
        $topXaiByEmotion = [];
        foreach ($xaiTriggersByEmotion as $emo => $phrases) {
            arsort($phrases);
            $items = [];
            foreach (array_slice($phrases, 0, 5, true) as $text => $count) {
                $items[] = ['text' => $text, 'count' => $count];
            }
            $topXaiByEmotion[$emo] = $items;
        }

        // Prioritaskan Frustrasi lalu Bingung pada daftar siswa perlu perhatian
        usort($studentsNeedingAttention, function ($a, $b) {
            $prio = ['Frustrasi' => 3, 'Bingung' => 2, 'Bosan' => 1];
            return ($prio[$b['label_emosi']] ?? 0) <=> ($prio[$a['label_emosi']] ?? 0);
        });

        $secr = $predictedCount > 0 ? round(($consistentCount / $predictedCount) * 100, 1) : 100.0;

        return [
            'total_refleksi' => $refleksis->count(),
            'total_terprediksi' => $predictedCount,
            'emotion_counts' => $emotionCounts,
            'sentiment_counts' => $sentimentCounts,
            'secr_percentage' => $secr,
            'dimension_emotion_matrix' => $dimensionEmotionMatrix,
            'media_emotion_matrix' => $mediaEmotionMatrix,
            'top_xai_by_emotion' => $topXaiByEmotion,
            'students_needing_attention' => $studentsNeedingAttention,
        ];
    }
}

