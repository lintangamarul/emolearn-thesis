"""Pydantic Schemas untuk Kontrak API Laravel <-> ML & XAI Service (Bagian 10)."""

from __future__ import annotations

from typing import Dict, List, Optional

from pydantic import BaseModel, Field


class PredictItemRequest(BaseModel):
    id: str = Field(..., description="ID unik refleksi siswa")
    text: str = Field(..., min_length=1, max_length=2000, description="Teks refleksi siswa")


class PredictOptions(BaseModel):
    top_ngrams: int = Field(default=3, ge=1, le=10)
    xai_method: str = Field(default="integrated_gradients")


class PredictBatchRequest(BaseModel):
    items: List[PredictItemRequest] = Field(..., min_length=1, max_length=32)
    options: Optional[PredictOptions] = Field(default_factory=PredictOptions)


class TaskPredictionOutput(BaseModel):
    label: str
    confidence: float
    probabilities: Dict[str, float]


class ConsistencyOutput(BaseModel):
    is_consistent: bool
    mapped_sentiment_from_emotion: str
    kl_divergence: float


class TriggerNgramItem(BaseModel):
    text: str
    n: int
    score: float


class TokenAttributionItem(BaseModel):
    word: str
    emotion_score: float
    sentiment_score: float


class XaiPayloadOutput(BaseModel):
    method: str
    trigger_ngrams_emotion: List[TriggerNgramItem]
    trigger_ngrams_sentiment: List[TriggerNgramItem]
    token_attributions: List[TokenAttributionItem]
    summary_explanation: str


class PredictItemResult(BaseModel):
    id: str
    sentiment: TaskPredictionOutput
    emotion: TaskPredictionOutput
    consistency: ConsistencyOutput
    xai: XaiPayloadOutput
    needs_review: bool
    warnings: List[str] = Field(default_factory=list)


class PredictBatchResponse(BaseModel):
    model_version: str
    results: List[PredictItemResult]


class ExplainCompareRequest(BaseModel):
    text: str = Field(..., min_length=1, max_length=2000)
    top_ngrams: int = Field(default=3, ge=1, le=10)

