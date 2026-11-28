"""Loader dan Stratified Splitter untuk Dataset Multitask (Sentimen + Emosi + Dimensi Interaksi)."""

from __future__ import annotations

import csv
import random
from collections import defaultdict
from dataclasses import dataclass
from pathlib import Path
from typing import List, Tuple

from emolearn_ml import EMOTION_TO_SENTIMENT


@dataclass
class ReflectionSample:
    id: str
    text: str
    label_emotion: str
    label_sentiment: str
    aspect: str
    persona: str
    source: str


def load_reflection_csv(csv_path: str | Path) -> List[ReflectionSample]:
    path = Path(csv_path)
    samples: List[ReflectionSample] = []
    with open(path, mode="r", encoding="utf-8") as f:
        reader = csv.DictReader(f)
        for row in reader:
            emotion = (row.get("label") or row.get("label_emotion") or "").strip()
            sentiment = (row.get("label_sentiment") or EMOTION_TO_SENTIMENT.get(emotion, "Netral")).strip()
            samples.append(
                ReflectionSample(
                    id=(row.get("id") or "").strip(),
                    text=(row.get("text") or "").strip(),
                    label_emotion=emotion,
                    label_sentiment=sentiment,
                    aspect=(row.get("aspect") or "tidak_spesifik").strip(),
                    persona=(row.get("persona") or "santai").strip(),
                    source=(row.get("source") or "synthetic_grammar_v2").strip(),
                )
            )
    return samples


def stratified_split(
    samples: List[ReflectionSample],
    train_ratio: float = 0.8,
    dev_ratio: float = 0.1,
    seed: int = 42,
) -> Tuple[List[ReflectionSample], List[ReflectionSample], List[ReflectionSample]]:
    rng = random.Random(seed)
    by_emotion = defaultdict(list)
    for s in samples:
        by_emotion[s.label_emotion].append(s)

    train_set, dev_set, test_set = [], [], []
    for _, group in sorted(by_emotion.items()):
        group_copy = list(group)
        rng.shuffle(group_copy)
        n = len(group_copy)
        n_train = int(n * train_ratio)
        n_dev = int(n * dev_ratio)
        train_set.extend(group_copy[:n_train])
        dev_set.extend(group_copy[n_train : n_train + n_dev])
        test_set.extend(group_copy[n_train + n_dev :])

    rng.shuffle(train_set)
    rng.shuffle(dev_set)
    rng.shuffle(test_set)
    return train_set, dev_set, test_set

