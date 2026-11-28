"""Agregasi skor atribusi dari subword WordPiece IndoBERT ke kata utuh Bahasa Indonesia."""

from __future__ import annotations

from typing import Dict, List, Sequence, Tuple

from emolearn_ml.preprocessing.normalizer import WordSpan


def aggregate_subword_attributions(
    word_spans: Sequence[WordSpan],
    subword_offsets: Sequence[Tuple[int, int]],
    subword_scores: Sequence[float],
) -> List[Dict[str, object]]:
    """
    Memetakan atribusi token WordPiece (dengan offset_mapping) kembali ke kata asli.

    Args:
        word_spans: Daftar WordSpan kata asli beserta [start_char, end_char).
        subword_offsets: Daftar (start_char, end_char) dari tokenizer WordPiece.
        subword_scores: Nilai atribusi tiap token subword.
    """
    word_raw_scores: List[float] = []
    for wsp in word_spans:
        overlapping: List[float] = []
        for (s_start, s_end), score in zip(subword_offsets, subword_scores):
            if s_start == 0 and s_end == 0:
                # Token spesial [CLS], [SEP], [PAD]
                continue
            if max(wsp.start_char, s_start) < min(wsp.end_char, s_end):
                overlapping.append(float(score))

        if overlapping:
            # Jumlahkan kontribusi subword pembentuk kata
            word_raw_scores.append(sum(overlapping))
        else:
            word_raw_scores.append(0.0)

    max_abs = max((abs(v) for v in word_raw_scores), default=1.0) or 1.0
    return [
        {
            "word": wsp.original,
            "score": round(max(0.0, val / max_abs), 4),
            "signed_score": round(val / max_abs, 4),
        }
        for wsp, val in zip(word_spans, word_raw_scores)
    ]

