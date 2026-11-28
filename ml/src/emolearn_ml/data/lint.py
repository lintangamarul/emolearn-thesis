"""Dataset Linter untuk Memverifikasi Kualitas Dataset Sintetis & Nyata (Bagian 13)."""

from __future__ import annotations

import csv
import re
from collections import Counter, defaultdict
from dataclasses import dataclass, field
from pathlib import Path
from typing import Dict, List, Set

from emolearn_ml import ASPECT_LABELS, EMOTION_LABELS, EMOTION_TO_SENTIMENT, SENTIMENT_LABELS

CORRUPTED_PATTERNS = [
    re.compile(r"\batidak\b", re.IGNORECASE),
    re.compile(r"\bngtidak\b", re.IGNORECASE),
    re.compile(r"\bpentidaksesan\b", re.IGNORECASE),
    re.compile(r"Hal tersebut rasanya", re.IGNORECASE),
    re.compile(r"Hal tersebut seluruh", re.IGNORECASE),
    re.compile(r"Demikian refleksi pembelajaran", re.IGNORECASE),
    re.compile(r"Laporan pembelajaran ini disusun secara objektif", re.IGNORECASE),
]


@dataclass
class DatasetLintResult:
    passed: bool
    total_rows: int
    emotion_counts: Dict[str, int]
    sentiment_counts: Dict[str, int]
    aspect_counts: Dict[str, int]
    corrupted_word_hits: int
    duplicate_texts: int
    cross_label_conflicts: int
    inconsistent_sentiment_labels: int
    shared_impact_clause_count: int
    errors: List[str] = field(default_factory=list)
    warnings: List[str] = field(default_factory=list)


def run_dataset_lint(csv_path: str | Path) -> DatasetLintResult:
    path = Path(csv_path)
    if not path.exists():
        raise FileNotFoundError(f"File dataset tidak ditemukan: {path}")

    emotion_counts: Counter = Counter()
    sentiment_counts: Counter = Counter()
    aspect_counts: Counter = Counter()
    text_to_labels: Dict[str, Set[str]] = defaultdict(set)
    impact_to_labels: Dict[str, Set[str]] = defaultdict(set)

    corrupted_hits = 0
    duplicate_texts = 0
    inconsistent_sentiment = 0
    errors: List[str] = []
    warnings: List[str] = []

    with open(path, mode="r", encoding="utf-8") as f:
        reader = csv.DictReader(f)
        rows = list(reader)

    for idx, row in enumerate(rows, start=2):
        text = (row.get("text") or "").strip()
        emotion = (row.get("label") or "").strip()
        sentiment = (row.get("label_sentiment") or EMOTION_TO_SENTIMENT.get(emotion, "")).strip()
        aspect = (row.get("aspect") or "").strip()
        impact_id = (row.get("impact_id") or "").strip()

        if emotion not in EMOTION_LABELS:
            errors.append(f"Baris {idx}: label emosi tidak valid '{emotion}'")
        if sentiment not in SENTIMENT_LABELS:
            errors.append(f"Baris {idx}: label sentimen tidak valid '{sentiment}'")
        if emotion in EMOTION_TO_SENTIMENT and sentiment != EMOTION_TO_SENTIMENT[emotion]:
            inconsistent_sentiment += 1
            errors.append(f"Baris {idx}: inkonsistensi {emotion} vs {sentiment}")

        if aspect and aspect not in ASPECT_LABELS:
            warnings.append(f"Baris {idx}: aspek '{aspect}' di luar 4 dimensi standar")

        emotion_counts[emotion] += 1
        sentiment_counts[sentiment] += 1
        if aspect:
            aspect_counts[aspect] += 1

        if text in text_to_labels:
            duplicate_texts += 1
        text_to_labels[text].add(emotion)

        if impact_id:
            impact_to_labels[impact_id].add(emotion)

        for pat in CORRUPTED_PATTERNS:
            if pat.search(text):
                corrupted_hits += 1
                if len(errors) < 10:
                    errors.append(f"Baris {idx}: terdeteksi artefak/kata rusak '{pat.pattern}' pada teks")

    cross_label_conflicts = sum(1 for labels in text_to_labels.values() if len(labels) > 1)
    if cross_label_conflicts > 0:
        errors.append(f"Terdapat {cross_label_conflicts} teks yang muncul di lebih dari satu label emosi.")

    shared_impacts = sum(1 for labels in impact_to_labels.values() if len(labels) > 1)

    passed = (
        len(errors) == 0
        and corrupted_hits == 0
        and cross_label_conflicts == 0
        and inconsistent_sentiment == 0
        and len(rows) > 0
    )

    return DatasetLintResult(
        passed=passed,
        total_rows=len(rows),
        emotion_counts=dict(emotion_counts),
        sentiment_counts=dict(sentiment_counts),
        aspect_counts=dict(aspect_counts),
        corrupted_word_hits=corrupted_hits,
        duplicate_texts=duplicate_texts,
        cross_label_conflicts=cross_label_conflicts,
        inconsistent_sentiment_labels=inconsistent_sentiment,
        shared_impact_clause_count=shared_impacts,
        errors=errors,
        warnings=warnings,
    )

