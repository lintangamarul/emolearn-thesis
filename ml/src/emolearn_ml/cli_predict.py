"""CLI Bridge untuk Inferensi & Komparasi XAI (mendukung pemanggilan langsung maupun HTTP)."""

from __future__ import annotations

import json
import sys
from pathlib import Path

from emolearn_ml.models.baseline import CalibratedMultitaskEngine
from emolearn_ml.xai.evaluate_xai import compute_comprehensiveness_and_sufficiency
from emolearn_ml.xai.lime_explainer import explain_with_lime

BASE_DIR = Path(__file__).resolve().parents[3]
STATE_FILE = BASE_DIR / "ml" / "artifacts" / "mtl_model_v1" / "model_state.json"


def main() -> None:
    raw_input = sys.stdin.read().strip()
    if not raw_input:
        print(json.dumps({"error": "Empty input"}))
        return

    payload = json.loads(raw_input)
    mode = payload.get("mode", "predict")

    if STATE_FILE.exists():
        engine = CalibratedMultitaskEngine.load(STATE_FILE)
    else:
        engine = CalibratedMultitaskEngine(variant="A")

    if mode == "compare":
        text = payload.get("text", "")
        top_ngrams = int(payload.get("top_ngrams", 3))
        ig_pred = engine.predict_and_explain(text, top_ngrams=top_ngrams, xai_method="integrated_gradients")
        lime_res = explain_with_lime(
            text,
            predict_fn=lambda t: engine.predict_and_explain(t, top_ngrams=2),
            num_samples=48,
        )
        ig_faith = compute_comprehensiveness_and_sufficiency(
            text,
            ig_pred["xai"]["token_attributions"],
            predict_fn=lambda t: engine.predict_and_explain(t, top_ngrams=2),
            task="emotion",
        )
        lime_faith = compute_comprehensiveness_and_sufficiency(
            text,
            lime_res["token_attributions"],
            predict_fn=lambda t: engine.predict_and_explain(t, top_ngrams=2),
            task="emotion",
        )
        out = {
            "model_version": engine.model_version,
            "sentiment": ig_pred["sentiment"],
            "emotion": ig_pred["emotion"],
            "consistency": ig_pred["consistency"],
            "comparison": {
                "cnn_ngram": {
                    "trigger_ngrams_emotion": ig_pred["xai"]["trigger_ngrams_emotion"],
                    "trigger_ngrams_sentiment": ig_pred["xai"]["trigger_ngrams_sentiment"],
                },
                "integrated_gradients": {
                    "token_attributions": ig_pred["xai"]["token_attributions"],
                    "faithfulness": ig_faith,
                },
                "lime": {
                    "token_attributions": lime_res["token_attributions"],
                    "faithfulness": lime_faith,
                },
            },
        }
        print(json.dumps(out, ensure_ascii=False))
        return

    items = payload.get("items", [])
    options = payload.get("options") or {}
    top_ngrams = int(options.get("top_ngrams", 3))
    xai_method = str(options.get("xai_method", "integrated_gradients"))

    results = []
    for item in items:
        res = engine.predict_and_explain(
            str(item.get("text", "")),
            top_ngrams=top_ngrams,
            xai_method=xai_method,
        )
        results.append({"id": str(item.get("id", "")), **res})

    print(
        json.dumps(
            {
                "model_version": engine.model_version,
                "results": results,
            },
            ensure_ascii=False,
        )
    )


if __name__ == "__main__":
    main()

