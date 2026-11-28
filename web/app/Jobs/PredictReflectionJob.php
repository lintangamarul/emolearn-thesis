<?php

namespace App\Jobs;

use App\Models\ModelVersi;
use App\Models\Prediksi;
use App\Models\Refleksi;
use App\Services\MlClient;
use App\Services\RecommendationEngine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class PredictReflectionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public int $refleksiId,
        public bool $triggerRecommendation = true
    ) {}

    public function handle(MlClient $mlClient, RecommendationEngine $recommendationEngine): void
    {
        $refleksi = Refleksi::with('sesi')->find($this->refleksiId);
        if (! $refleksi) {
            return;
        }

        $response = $mlClient->predictSingle((string) $refleksi->id, $refleksi->teks);
        $res = $response['result'];
        $modelVersionName = $response['model_version'] ?? 'mtl-indobert-cnn-v1.0.0';

        $modelVersi = ModelVersi::where('nama', $modelVersionName)->first()
            ?? ModelVersi::where('is_active', true)->first();

        $predEmo = $res['emotion']['label'] ?? 'Netral';
        $confEmo = (float) ($res['emotion']['confidence'] ?? 0.0);
        $probsEmo = $res['emotion']['probabilities'] ?? [];

        $predSent = $res['sentiment']['label'] ?? (Refleksi::EMOTION_TO_SENTIMENT[$predEmo] ?? 'Netral');
        $confSent = (float) ($res['sentiment']['confidence'] ?? 0.0);
        $probsSent = $res['sentiment']['probabilities'] ?? [];

        $isConsistent = (bool) ($res['consistency']['is_consistent'] ?? ($predSent === (Refleksi::EMOTION_TO_SENTIMENT[$predEmo] ?? 'Netral')));
        $needsReview = (bool) ($res['needs_review'] ?? false);

        if ($refleksi->emosi_mandiri && $refleksi->emosi_mandiri !== $predEmo) {
            $needsReview = true;
        }

        Prediksi::updateOrCreate(
            ['refleksi_id' => $refleksi->id],
            [
                'model_versi_id' => $modelVersi?->id,
                'label_emosi' => $predEmo,
                'confidence_emosi' => $confEmo,
                'probabilitas_emosi' => $probsEmo,
                'label_sentimen' => $predSent,
                'confidence_sentimen' => $confSent,
                'probabilitas_sentimen' => $probsSent,
                'is_consistent' => $isConsistent,
                'frasa_pemicu' => [
                    'emotion' => $res['xai']['trigger_ngrams_emotion'] ?? [],
                    'sentiment' => $res['xai']['trigger_ngrams_sentiment'] ?? [],
                ],
                'xai_token_attributions' => $res['xai']['token_attributions'] ?? [],
                'xai_summary' => $res['xai']['summary_explanation'] ?? null,
                'xai_method' => $res['xai']['method'] ?? 'cnn_ngram+integrated_gradients',
                'status' => 'done',
                'needs_review' => $needsReview,
                'predicted_at' => now(),
            ]
        );

        if ($this->triggerRecommendation && $refleksi->sesi) {
            $recommendationEngine->evaluateForSession($refleksi->sesi);
        }
    }
}

