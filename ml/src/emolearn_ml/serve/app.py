"""Layanan REST FastAPI untuk Inferensi Multitask IndoBERT-CNN & Explainable AI (Bagian 10).

Endpoints:
- GET  /health
- GET  /v1/model/info
- POST /v1/predict
- POST /v1/explain/compare
- POST /v1/reload
"""

from __future__ import annotations

import json
import os
from pathlib import Path
from typing import Dict, Optional

from fastapi import Depends, FastAPI, Header, HTTPException, status

from emolearn_ml import ASPECT_LABELS, EMOTION_LABELS, SENTIMENT_LABELS
from emolearn_ml.data.loader import load_reflection_csv
from emolearn_ml.models.baseline import CalibratedMultitaskEngine
from emolearn_ml.serve.schemas import (
    ExplainCompareRequest,
    PredictBatchRequest,
    PredictBatchResponse,
)
from emolearn_ml.xai.evaluate_xai import compute_comprehensiveness_and_sufficiency
from emolearn_ml.xai.lime_explainer import explain_with_lime

BASE_DIR = Path(__file__).resolve().parents[4]
DEFAULT_ARTIFACT_DIR = BASE_DIR / "ml" / "artifacts" / "mtl_model_v1"
DEFAULT_DATASET_PATH = BASE_DIR / "data" / "synthetic" / "v2" / "Dataset_Refleksi_Siswa_v2.csv"


class ModelRegistry:
    def __init__(self) -> None:
        self.engine: Optional[CalibratedMultitaskEngine] = None
        self.metrics: Dict[str, object] = {}
        self.artifact_dir = Path(os.getenv("ML_ARTIFACT_DIR", str(DEFAULT_ARTIFACT_DIR)))

    def load_or_initialize(self) -> None:
        state_file = self.artifact_dir / "model_state.json"
        metrics_file = self.artifact_dir / "metrics.json"
        if state_file.exists():
            self.engine = CalibratedMultitaskEngine.load(state_file)
        else:
            self.engine = CalibratedMultitaskEngine(variant="A")
            if DEFAULT_DATASET_PATH.exists():
                samples = load_reflection_csv(DEFAULT_DATASET_PATH)
                self.engine.fit(samples)
                self.engine.save(state_file)

        if metrics_file.exists():
            with open(metrics_file, "r", encoding="utf-8") as f:
                self.metrics = json.load(f)


registry = ModelRegistry()
app = FastAPI(
    title="EmoLearn Multitask IndoBERT-CNN + XAI Service",
    description="Layanan Inferensi Analisis Sentimen (3 Kelas), Deteksi Emosi (6 Kelas), dan Explainable AI (CNN N-Gram + Integrated Gradients + LIME).",
    version="1.0.0",
)


@app.on_event("startup")
def on_startup() -> None:
    registry.load_or_initialize()


def verify_service_token(
    x_service_token: Optional[str] = Header(default=None, alias="X-Service-Token")
) -> None:
    expected = os.getenv("ML_SERVICE_TOKEN", "")
    if expected and x_service_token != expected:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Token layanan internal (X-Service-Token) tidak valid.",
        )


@app.get("/health")
def health_check() -> Dict[str, object]:
    if registry.engine is None:
        registry.load_or_initialize()
    return {
        "status": "ok",
        "model_loaded": registry.engine is not None,
        "model_version": registry.engine.model_version if registry.engine else None,
        "tasks": ["sentiment_3class", "emotion_6class", "xai_dual_level"],
    }


@app.get("/v1/model/info", dependencies=[Depends(verify_service_token)])
def model_info() -> Dict[str, object]:
    if registry.engine is None:
        registry.load_or_initialize()
    return {
        "model_version": registry.engine.model_version if registry.engine else "unknown",
        "architecture": "Multitask IndoBERT-CNN + Dual-Level XAI (CNN Attribution, IG, LIME)",
        "label_map": {
            "sentiment": SENTIMENT_LABELS,
            "emotion": EMOTION_LABELS,
            "interaction_dimensions": ASPECT_LABELS,
        },
        "metrics": registry.metrics,
    }


@app.post(
    "/v1/predict",
    response_model=PredictBatchResponse,
    dependencies=[Depends(verify_service_token)],
)
def predict_batch(payload: PredictBatchRequest) -> Dict[str, object]:
    if registry.engine is None:
        registry.load_or_initialize()
    assert registry.engine is not None

    top_ngrams = payload.options.top_ngrams if payload.options else 3
    xai_method = payload.options.xai_method if payload.options else "integrated_gradients"

    results = []
    for item in payload.items:
        pred = registry.engine.predict_and_explain(
            item.text, top_ngrams=top_ngrams, xai_method=xai_method
        )
        results.append({"id": item.id, **pred})

    return {
        "model_version": registry.engine.model_version,
        "results": results,
    }


@app.post("/v1/explain/compare", dependencies=[Depends(verify_service_token)])
def explain_compare(payload: ExplainCompareRequest) -> Dict[str, object]:
    """Membandingkan atribusi CNN N-Gram, Integrated Gradients, dan LIME beserta Faithfulness."""
    if registry.engine is None:
        registry.load_or_initialize()
    assert registry.engine is not None

    ig_pred = registry.engine.predict_and_explain(
        payload.text,
        top_ngrams=payload.top_ngrams,
        xai_method="integrated_gradients",
    )
    lime_res = explain_with_lime(
        payload.text,
        predict_fn=lambda t: registry.engine.predict_and_explain(t, top_ngrams=2),
        num_samples=48,
    )

    ig_faith = compute_comprehensiveness_and_sufficiency(
        payload.text,
        ig_pred["xai"]["token_attributions"],
        predict_fn=lambda t: registry.engine.predict_and_explain(t, top_ngrams=2),
        task="emotion",
    )
    lime_faith = compute_comprehensiveness_and_sufficiency(
        payload.text,
        lime_res["token_attributions"],
        predict_fn=lambda t: registry.engine.predict_and_explain(t, top_ngrams=2),
        task="emotion",
    )

    return {
        "model_version": registry.engine.model_version,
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


@app.post("/v1/reload", dependencies=[Depends(verify_service_token)])
def reload_model() -> Dict[str, object]:
    registry.load_or_initialize()
    return {
        "status": "reloaded",
        "model_version": registry.engine.model_version if registry.engine else None,
    }

