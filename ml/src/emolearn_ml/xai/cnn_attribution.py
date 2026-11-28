"""Intrinsic XAI: Ekstraksi Frasa Pemicu N-Gram dari Aktivasi Filter 1D-CNN (Bagian 8.4.1).

Rumus Skor Filter CNN ke Kelas Target c:
    s_f^(c) = m_f * w_{f -> c}
di mana m_f adalah aktivasi maksimum filter f sebelum Global Max-Pooling, dan w_{f -> c}
adalah bobot linear efektif dari filter f menuju logit kelas c.
"""

from __future__ import annotations

from typing import Dict, List, Sequence, Tuple

try:
    import torch

    TORCH_AVAILABLE = True
except ImportError:
    TORCH_AVAILABLE = False


def extract_cnn_trigger_ngrams(
    xai_traces: List[Dict[str, "torch.Tensor"]],
    effective_weights: "torch.Tensor",
    target_class_idx: int,
    tokens: Sequence[str],
    subword_offsets: Sequence[Tuple[int, int]],
    original_text: str,
    top_k: int = 3,
) -> List[Dict[str, object]]:
    """
    Mengekstrak Top-K frasa n-gram (k=2,3,4) yang paling berkontribusi terhadap kelas target.
    """
    if not TORCH_AVAILABLE:
        return []

    class_weights = effective_weights[target_class_idx].detach().cpu()  # (total_filters,)
    candidates: Dict[str, Tuple[int, float]] = {}
    filter_offset = 0

    for block in xai_traces:
        k = int(block["kernel_size"])
        max_acts = block["max_activations"][0].detach().cpu()  # (num_filters,)
        argmax_pos = block["argmax_positions"][0].detach().cpu()  # (num_filters,)
        num_filters = max_acts.size(0)

        w_slice = class_weights[filter_offset : filter_offset + num_filters]
        filter_offset += num_filters

        scores = max_acts * w_slice  # s_f^(c) = m_f * w_{f -> c}
        for f_idx in range(num_filters):
            score_val = float(scores[f_idx].item())
            if score_val <= 0:
                continue
            start_tok = int(argmax_pos[f_idx].item())
            end_tok = min(len(subword_offsets) - 1, start_tok + k - 1)

            # Abaikan jika menyentuh token spesial [CLS] atau [SEP]
            valid_offsets = [
                subword_offsets[t]
                for t in range(start_tok, end_tok + 1)
                if subword_offsets[t][1] > subword_offsets[t][0]
            ]
            if not valid_offsets:
                continue

            char_start = valid_offsets[0][0]
            char_end = valid_offsets[-1][1]
            phrase = original_text[char_start:char_end].strip(" .,!?;:\"'")
            if len(phrase) < 2:
                continue

            if phrase not in candidates or score_val > candidates[phrase][1]:
                candidates[phrase] = (k, score_val)

    sorted_items = sorted(candidates.items(), key=lambda x: x[1][1], reverse=True)
    max_score = sorted_items[0][1][1] if sorted_items else 1.0
    results: List[Dict[str, object]] = []
    for phrase, (k, raw_s) in sorted_items[:top_k]:
        results.append(
            {
                "text": phrase,
                "n": k,
                "score": round(min(0.99, raw_s / (max_score * 1.05)), 4),
            }
        )
    return results

