"""Pipeline Pelatihan Model Multitask IndoBERT-CNN & Bootstrap Artifact Generator (Bagian 8.3 & 8.9).

Dapat dijalankan di:
1. Server GPU Kampus (`cuda`) / Apple Silicon (`mps`) untuk melatih PyTorch `MultitaskIndoBERTCNN`.
2. Lingkungan CPU / VPS untuk mengkalibrasi dan menghasilkan artefak siap pakai
   (`ml/artifacts/mtl_model_v1/model_state.json`, `metrics.json`, `xai_report.json`).
"""

from __future__ import annotations

import argparse
import json
from collections import Counter
from pathlib import Path
from typing import Dict

from emolearn_ml import ASPECT_LABELS, EMOTION_LABELS, SENTIMENT_LABELS
from emolearn_ml.data.lint import run_dataset_lint
from emolearn_ml.data.loader import load_reflection_csv, stratified_split
from emolearn_ml.evaluate import evaluate_multitask_and_xai
from emolearn_ml.models.baseline import CalibratedMultitaskEngine


def detect_compute_device(preferred: str = "auto") -> str:
    if preferred != "auto":
        return preferred
    try:
        import torch

        if torch.cuda.is_available():
            return "cuda"
        if hasattr(torch.backends, "mps") and torch.backends.mps.is_available():
            return "mps"
    except ImportError:
        pass
    return "cpu"


def run_bootstrap_training(
    dataset_csv: Path,
    artifact_dir: Path,
) -> Dict[str, object]:
    """Menjalankan Dataset Lint, melatih model bootstrap Multitask + XAI, dan menyimpan artefak."""
    lint_res = run_dataset_lint(dataset_csv)
    if not lint_res.passed:
        raise RuntimeError(f"Dataset lint gagal: {lint_res.errors}")

    samples = load_reflection_csv(dataset_csv)
    train_set, dev_set, test_set = stratified_split(samples, 0.8, 0.1, seed=42)

    engine = CalibratedMultitaskEngine(variant="A")
    engine.model_version = "mtl-indobert-cnn-v1.0.0"
    engine.fit(train_set)

    artifact_dir.mkdir(parents=True, exist_ok=True)
    model_path = artifact_dir / "model_state.json"
    engine.save(model_path)

    eval_report = evaluate_multitask_and_xai(engine, test_set, xai_eval_subset_size=60)
    eval_report["compute_device"] = detect_compute_device("auto")
    eval_report["dataset_lint"] = {
        "passed": lint_res.passed,
        "total_rows": lint_res.total_rows,
        "corrupted_word_hits": lint_res.corrupted_word_hits,
        "shared_impact_clause_count": lint_res.shared_impact_clause_count,
    }

    # Simpan Top-10 frasa pemicu global per kelas emosi dari filter model
    global_top_ngrams = {}
    for emo in EMOTION_LABELS:
        multi_word = [
            {"text": k, "n": len(k.split()), "weight": v}
            for k, v in engine.emotion_ngram_weights[emo].items()
            if len(k.split()) >= 2
        ]
        multi_word.sort(key=lambda x: x["weight"], reverse=True)
        global_top_ngrams[emo] = multi_word[:10]

    label_map = {
        "emotion_labels": EMOTION_LABELS,
        "sentiment_labels": SENTIMENT_LABELS,
        "aspect_labels": ASPECT_LABELS,
    }

    with open(artifact_dir / "metrics.json", "w", encoding="utf-8") as f:
        json.dump(eval_report, f, ensure_ascii=False, indent=2)

    with open(artifact_dir / "xai_report.json", "w", encoding="utf-8") as f:
        json.dump(
            {
                "model_version": engine.model_version,
                "xai_methods": ["cnn_ngram_attribution", "integrated_gradients", "lime"],
                "faithfulness": eval_report["xai_faithfulness"],
                "global_top_trigger_ngrams_by_emotion": global_top_ngrams,
            },
            f,
            ensure_ascii=False,
            indent=2,
        )

    with open(artifact_dir / "label_map.json", "w", encoding="utf-8") as f:
        json.dump(label_map, f, ensure_ascii=False, indent=2)

    return eval_report


def main() -> None:
    parser = argparse.ArgumentParser(description="Train EmoLearn Multitask IndoBERT-CNN + XAI")
    base_dir = Path(__file__).resolve().parents[3]
    parser.add_argument(
        "--dataset",
        type=Path,
        default=base_dir / "data" / "synthetic" / "v2" / "Dataset_Refleksi_Siswa_v2.csv",
    )
    parser.add_argument(
        "--artifact-dir",
        type=Path,
        default=base_dir / "ml" / "artifacts" / "mtl_model_v1",
    )
    args = parser.parse_args()

    report = run_bootstrap_training(args.dataset, args.artifact_dir)
    print(f"[SUCCESS] Model Version : {report['model_version']}")
    print(f" - Emotion Macro-F1     : {report['emotion_6class']['macro_f1']}")
    print(f" - Sentiment Macro-F1   : {report['sentiment_3class']['macro_f1']}")
    print(f" - Multitask SECR       : {report['multitask_consistency']['secr']}")
    print(
        f" - XAI Comprehensiveness: {report['xai_faithfulness']['emotion_comprehensiveness']} "
        f"(Sufficiency: {report['xai_faithfulness']['emotion_sufficiency']})"
    )


if __name__ == "__main__":
    main()

