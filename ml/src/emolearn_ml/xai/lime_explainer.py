"""Post-Hoc Model-Agnostic XAI: LIME Explainer untuk Multitask Sentimen & Emosi (Bagian 8.4.2)."""

from __future__ import annotations

import random
import re
from typing import Callable, Dict, List

from emolearn_ml import EMOTION_LABELS, SENTIMENT_LABELS


def explain_with_lime(
    text: str,
    predict_fn: Callable[[str], Dict[str, object]],
    num_samples: int = 80,
    seed: int = 42,
) -> Dict[str, object]:
    """
    Menghasilkan atribusi kata berbasis perturbasi lokal (LIME-style masked neighborhood)
    untuk kedua kepala klasifikasi (Emosi dan Sentimen).
    """
    rng = random.Random(seed)
    words = re.findall(r"\S+", text.strip())
    if not words:
        return {"token_attributions": [], "method": "lime"}

    base_pred = predict_fn(text)
    pred_emo_label = base_pred["emotion"]["label"]
    pred_sent_label = base_pred["sentiment"]["label"]
    base_emo_prob = float(base_pred["emotion"]["probabilities"][pred_emo_label])
    base_sent_prob = float(base_pred["sentiment"]["probabilities"][pred_sent_label])

    n_words = len(words)
    emo_drops = [0.0] * n_words
    sent_drops = [0.0] * n_words
    counts = [0] * n_words

    # 1. Leave-one-out exact occlusion untuk setiap kata
    for i in range(n_words):
        masked_words = [w for idx, w in enumerate(words) if idx != i]
        masked_text = " ".join(masked_words) if masked_words else "netral"
        p = predict_fn(masked_text)
        p_emo = float(p["emotion"]["probabilities"].get(pred_emo_label, 0.0))
        p_sent = float(p["sentiment"]["probabilities"].get(pred_sent_label, 0.0))
        emo_drops[i] += max(0.0, base_emo_prob - p_emo)
        sent_drops[i] += max(0.0, base_sent_prob - p_sent)
        counts[i] += 1

    # 2. Random coalition sampling (neighborhood perturbation LIME)
    samples_to_run = min(num_samples, max(16, n_words * 3))
    for _ in range(samples_to_run):
        keep_mask = [rng.random() > 0.35 for _ in range(n_words)]
        if not any(keep_mask) or all(keep_mask):
            continue
        perturbed_text = " ".join(w for w, k in zip(words, keep_mask) if k)
        p = predict_fn(perturbed_text)
        p_emo = float(p["emotion"]["probabilities"].get(pred_emo_label, 0.0))
        p_sent = float(p["sentiment"]["probabilities"].get(pred_sent_label, 0.0))
        delta_emo = max(0.0, base_emo_prob - p_emo)
        delta_sent = max(0.0, base_sent_prob - p_sent)
        dropped_indices = [idx for idx, k in enumerate(keep_mask) if not k]
        share = max(1, len(dropped_indices))
        for idx in dropped_indices:
            emo_drops[idx] += delta_emo / share
            sent_drops[idx] += delta_sent / share
            counts[idx] += 1

    avg_emo = [emo_drops[i] / max(1, counts[i]) for i in range(n_words)]
    avg_sent = [sent_drops[i] / max(1, counts[i]) for i in range(n_words)]

    max_e = max(avg_emo) if max(avg_emo) > 0 else 1.0
    max_s = max(avg_sent) if max(avg_sent) > 0 else 1.0

    token_attributions: List[Dict[str, object]] = []
    for i, w in enumerate(words):
        token_attributions.append(
            {
                "word": w,
                "emotion_score": round(min(0.99, max(0.01, avg_emo[i] / max_e)), 4),
                "sentiment_score": round(min(0.99, max(0.01, avg_sent[i] / max_s)), 4),
            }
        )

    return {
        "method": "lime",
        "predicted_emotion": pred_emo_label,
        "predicted_sentiment": pred_sent_label,
        "token_attributions": token_attributions,
    }

