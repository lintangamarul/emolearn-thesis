"""Evaluasi Komprehensif Multitask (Sentimen + Emosi + SECR) & Explainable AI (Bagian 8.5 & 8.6)."""

from __future__ import annotations

from collections import Counter
from typing import Dict, List, Sequence

from emolearn_ml import EMOTION_LABELS, EMOTION_TO_SENTIMENT, SENTIMENT_LABELS
from emolearn_ml.data.loader import ReflectionSample
from emolearn_ml.models.baseline import CalibratedMultitaskEngine
from emolearn_ml.xai.evaluate_xai import compute_comprehensiveness_and_sufficiency


def compute_classification_metrics(
    y_true: Sequence[str],
    y_pred: Sequence[str],
    labels: Sequence[str],
) -> Dict[str, object]:
    """Menghitung Accuracy, Macro/Weighted Precision, Recall, F1-Score, dan Confusion Matrix."""
    n = len(y_true)
    if n == 0:
        return {}

    correct = sum(1 for t, p in zip(y_true, y_pred) if t == p)
    accuracy = correct / n

    per_class: Dict[str, Dict[str, float]] = {}
    cm: Dict[str, Dict[str, int]] = {l_true: {l_pred: 0 for l_pred in labels} for l_true in labels}

    for t, p in zip(y_true, y_pred):
        if t in cm and p in cm[t]:
            cm[t][p] += 1

    f1_list: List[float] = []
    prec_list: List[float] = []
    rec_list: List[float] = []
    weighted_f1_sum = 0.0
    support_counts = Counter(y_true)

    for label in labels:
        tp = cm[label][label]
        fp = sum(cm[other][label] for other in labels if other != label)
        fn = sum(cm[label][other] for other in labels if other != label)

        prec = tp / (tp + fp) if (tp + fp) > 0 else 0.0
        rec = tp / (tp + fn) if (tp + fn) > 0 else 0.0
        f1 = (2 * prec * rec) / (prec + rec) if (prec + rec) > 0 else 0.0

        per_class[label] = {
            "precision": round(prec, 4),
            "recall": round(rec, 4),
            "f1": round(f1, 4),
            "support": support_counts[label],
        }
        prec_list.append(prec)
        rec_list.append(rec)
        f1_list.append(f1)
        weighted_f1_sum += f1 * support_counts[label]

    macro_prec = sum(prec_list) / len(labels)
    macro_rec = sum(rec_list) / len(labels)
    macro_f1 = sum(f1_list) / len(labels)
    weighted_f1 = weighted_f1_sum / n

    return {
        "accuracy": round(accuracy, 4),
        "macro_precision": round(macro_prec, 4),
        "macro_recall": round(macro_rec, 4),
        "macro_f1": round(macro_f1, 4),
        "weighted_f1": round(weighted_f1, 4),
        "per_class": per_class,
        "confusion_matrix": cm,
    }


def evaluate_multitask_and_xai(
    engine: CalibratedMultitaskEngine,
    test_samples: Sequence[ReflectionSample],
    xai_eval_subset_size: int = 60,
) -> Dict[str, object]:
    """Mengevaluasi model Multitask (Sentimen + Emosi + SECR) beserta metrik XAI."""
    y_true_emo: List[str] = []
    y_pred_emo: List[str] = []
    y_true_sent: List[str] = []
    y_pred_sent: List[str] = []
    consistent_count = 0

    for sample in test_samples:
        res = engine.predict_and_explain(sample.text, top_ngrams=3)
        pred_e = res["emotion"]["label"]
        pred_s = res["sentiment"]["label"]
        y_true_emo.append(sample.label_emotion)
        y_pred_emo.append(pred_e)
        y_true_sent.append(sample.label_sentiment)
        y_pred_sent.append(pred_s)

        if res["consistency"]["is_consistent"]:
            consistent_count += 1

    emo_metrics = compute_classification_metrics(y_true_emo, y_pred_emo, EMOTION_LABELS)
    sent_metrics = compute_classification_metrics(y_true_sent, y_pred_sent, SENTIMENT_LABELS)
    secr = round(consistent_count / max(1, len(test_samples)), 4)

    # Evaluasi Kuantitatif XAI (Comprehensiveness & Sufficiency) pada subset
    subset = list(test_samples[:xai_eval_subset_size])
    comp_emo_vals: List[float] = []
    suff_emo_vals: List[float] = []
    comp_sent_vals: List[float] = []
    suff_sent_vals: List[float] = []

    for sample in subset:
        pred = engine.predict_and_explain(sample.text, top_ngrams=3)
        attrs = pred["xai"]["token_attributions"]
        m_emo = compute_comprehensiveness_and_sufficiency(
            sample.text,
            attrs,
            predict_fn=lambda t: engine.predict_and_explain(t, top_ngrams=2),
            task="emotion",
        )
        m_sent = compute_comprehensiveness_and_sufficiency(
            sample.text,
            attrs,
            predict_fn=lambda t: engine.predict_and_explain(t, top_ngrams=2),
            task="sentiment",
        )
        comp_emo_vals.append(m_emo["comprehensiveness"])
        suff_emo_vals.append(m_emo["sufficiency"])
        comp_sent_vals.append(m_sent["comprehensiveness"])
        suff_sent_vals.append(m_sent["sufficiency"])

    return {
        "model_version": engine.model_version,
        "num_eval_samples": len(test_samples),
        "emotion_6class": emo_metrics,
        "sentiment_3class": sent_metrics,
        "multitask_consistency": {
            "secr": secr,
            "consistent_predictions": consistent_count,
            "total_predictions": len(test_samples),
        },
        "xai_faithfulness": {
            "num_xai_samples": len(subset),
            "emotion_comprehensiveness": round(
                sum(comp_emo_vals) / max(1, len(comp_emo_vals)), 4
            ),
            "emotion_sufficiency": round(
                sum(suff_emo_vals) / max(1, len(suff_emo_vals)), 4
            ),
            "sentiment_comprehensiveness": round(
                sum(comp_sent_vals) / max(1, len(comp_sent_vals)), 4
            ),
            "sentiment_sufficiency": round(
                sum(suff_sent_vals) / max(1, len(suff_sent_vals)), 4
            ),
        },
    }

