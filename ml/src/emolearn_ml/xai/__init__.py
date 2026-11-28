"""Explainable AI (XAI) Package for Multitask IndoBERT-CNN (Section 8.4, RM 3)."""

from .cnn_attribution import extract_cnn_trigger_ngrams
from .evaluate_xai import compute_comprehensiveness_and_sufficiency, compute_rationale_iou
from .integrated_gradients import compute_integrated_gradients_attribution
from .lime_explainer import explain_with_lime
from .word_aggregator import aggregate_subword_attributions

__all__ = [
    "extract_cnn_trigger_ngrams",
    "compute_comprehensiveness_and_sufficiency",
    "compute_rationale_iou",
    "compute_integrated_gradients_attribution",
    "explain_with_lime",
    "aggregate_subword_attributions",
]

