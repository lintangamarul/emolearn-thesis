"""Unit Tests untuk Dataset Lint, Preprocessing, Multitask Model, dan Explainable AI (XAI)."""

from __future__ import annotations

import unittest
from pathlib import Path

from emolearn_ml.data.lint import run_dataset_lint
from emolearn_ml.data.loader import load_reflection_csv, stratified_split
from emolearn_ml.models.baseline import CalibratedMultitaskEngine
from emolearn_ml.preprocessing.normalizer import TextNormalizer
from emolearn_ml.xai.evaluate_xai import (
    compute_comprehensiveness_and_sufficiency,
    compute_rationale_iou,
)
from emolearn_ml.xai.lime_explainer import explain_with_lime

BASE_DIR = Path(__file__).resolve().parents[2]
DATASET_V2_PATH = BASE_DIR / "data" / "synthetic" / "v2" / "Dataset_Refleksi_Siswa_v2.csv"


class TestEmoLearnMLAndXAI(unittest.TestCase):
    def test_dataset_v2_lint_passes_with_zero_corrupted_words(self) -> None:
        res = run_dataset_lint(DATASET_V2_PATH)
        self.assertTrue(res.passed, f"Lint gagal: {res.errors}")
        self.assertEqual(res.total_rows, 12000)
        self.assertEqual(res.corrupted_word_hits, 0)
        self.assertEqual(res.cross_label_conflicts, 0)
        self.assertEqual(res.inconsistent_sentiment_labels, 0)
        self.assertGreater(res.shared_impact_clause_count, 0)

    def test_text_normalizer_preserves_word_boundaries_and_negations(self) -> None:
        norm_a = TextNormalizer(variant="A")
        clean_a, spans = norm_a.preprocess(
            "Penjelasannya agak muter-muter dan saya gak paham pengaksesan modulnya bgt!"
        )
        self.assertIn("agak", clean_a)
        self.assertIn("tidak", clean_a)
        self.assertIn("pengaksesan", clean_a)
        self.assertNotIn("atidak", clean_a)
        self.assertNotIn("pentidaksesan", clean_a)
        self.assertEqual(len(spans), 10)

        norm_b = TextNormalizer(variant="B")
        clean_b, _ = norm_b.preprocess("Saya tidak dan belum paham yang ada di modul ini")
        self.assertIn("tidak", clean_b)
        self.assertIn("belum", clean_b)
        self.assertNotIn("yang", clean_b.split())

    def test_multitask_prediction_and_dual_level_xai(self) -> None:
        samples = load_reflection_csv(DATASET_V2_PATH)
        train_set, _, _ = stratified_split(samples[:600], 0.8, 0.1, seed=42)
        engine = CalibratedMultitaskEngine(variant="A")
        engine.fit(train_set)

        text = (
            "pas mau kirim jawaban mendadak aplikasinya force close dan drafnya hilang, "
            "capek hati ngerjain tugas kalau kendala teknisnya gak kunjung kelar."
        )
        out = engine.predict_and_explain(text, top_ngrams=3)

        self.assertEqual(out["emotion"]["label"], "Frustrasi")
        self.assertEqual(out["sentiment"]["label"], "Negatif")
        self.assertTrue(out["consistency"]["is_consistent"])
        self.assertEqual(len(out["xai"]["token_attributions"]), len(text.split()))
        self.assertGreaterEqual(len(out["xai"]["trigger_ngrams_emotion"]), 1)

        # Evaluasi XAI Comprehensiveness & Sufficiency
        faith = compute_comprehensiveness_and_sufficiency(
            text,
            out["xai"]["token_attributions"],
            predict_fn=lambda t: engine.predict_and_explain(t, top_ngrams=2),
            task="emotion",
        )
        self.assertGreater(faith["comprehensiveness"], 0.0)

        # Uji LIME Explainer
        lime_out = explain_with_lime(
            text,
            predict_fn=lambda t: engine.predict_and_explain(t, top_ngrams=2),
            num_samples=20,
        )
        self.assertEqual(len(lime_out["token_attributions"]), len(text.split()))

        # Uji Rationale IoU
        iou = compute_rationale_iou(["force", "close", "hilang"], ["force", "close", "drafnya"])
        self.assertGreater(iou, 0.4)


if __name__ == "__main__":
    unittest.main()

