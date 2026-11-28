r"""Evaluasi Kuantitatif Explainable AI (XAI): Faithfulness & Plausibility (Bagian 8.4.3, RM 3).

Metrik:
1. Comprehensiveness (semakin tinggi semakin baik):
   Penurunan probabilitas prediksi saat top-k% kata terpenting menurut XAI dihapus:
   Comp = P(y = y_hat | x) - P(y = y_hat | x \ r_k)
2. Sufficiency (semakin rendah semakin baik):
   Selisih probabilitas prediksi saat model HANYA diberi top-k% kata terpenting XAI (r_k):
   Suff = P(y = y_hat | x) - P(y = y_hat | r_k)
3. Plausibility / Rationale IoU (kesesuaian antara token XAI dan rasional manusia).
"""

from __future__ import annotations

import math
from typing import Callable, Dict, List, Sequence, Set


def compute_comprehensiveness_and_sufficiency(
    text: str,
    token_attributions: Sequence[Dict[str, object]],
    predict_fn: Callable[[str], Dict[str, object]],
    task: str = "emotion",
    ratios: Sequence[float] = (0.10, 0.20, 0.30),
) -> Dict[str, float]:
    """Menghitung rata-rata Area Under Perturbation Curve untuk Comprehensiveness & Sufficiency."""
    if not token_attributions:
        return {"comprehensiveness": 0.0, "sufficiency": 0.0}

    base_out = predict_fn(text)
    pred_label = base_out[task]["label"]
    base_prob = float(base_out[task]["probabilities"][pred_label])

    score_key = "emotion_score" if task == "emotion" else "sentiment_score"
    n_words = len(token_attributions)

    ranked_indices = sorted(
        range(n_words),
        key=lambda i: float(token_attributions[i].get(score_key, 0.0)),
        reverse=True,
    )

    comp_scores: List[float] = []
    suff_scores: List[float] = []

    for r in ratios:
        k = max(1, min(n_words - 1, math.ceil(n_words * r))) if n_words > 1 else 1
        top_k_set: Set[int] = set(ranked_indices[:k])

        # 1. Teks tanpa kata rasional top-k (x \ r_k) -> untuk Comprehensiveness
        removed_words = [
            str(token_attributions[i]["word"])
            for i in range(n_words)
            if i not in top_k_set
        ]
        removed_text = " ".join(removed_words) if removed_words else "netral"
        prob_removed = float(
            predict_fn(removed_text)[task]["probabilities"].get(pred_label, 0.0)
        )
        comp_scores.append(max(0.0, base_prob - prob_removed))

        # 2. Teks HANYA berisi kata rasional top-k (r_k) -> untuk Sufficiency
        kept_words = [
            str(token_attributions[i]["word"])
            for i in range(n_words)
            if i in top_k_set
        ]
        kept_text = " ".join(kept_words) if kept_words else "netral"
        prob_kept = float(
            predict_fn(kept_text)[task]["probabilities"].get(pred_label, 0.0)
        )
        suff_scores.append(max(0.0, base_prob - prob_kept))

    return {
        "comprehensiveness": round(sum(comp_scores) / len(comp_scores), 4),
        "sufficiency": round(sum(suff_scores) / len(suff_scores), 4),
        "base_confidence": round(base_prob, 4),
    }


def compute_rationale_iou(
    predicted_top_words: Sequence[str],
    human_rationale_words: Sequence[str],
) -> float:
    """Menghitung Intersection-over-Union (IoU) tingkat token antara XAI dan anotator manusia."""
    set_pred = {w.lower().strip(".,!?;:") for w in predicted_top_words if w.strip()}
    set_human = {w.lower().strip(".,!?;:") for w in human_rationale_words if w.strip()}
    if not set_pred and not set_human:
        return 1.0
    if not set_pred or not set_human:
        return 0.0
    return round(len(set_pred & set_human) / len(set_pred | set_human), 4)