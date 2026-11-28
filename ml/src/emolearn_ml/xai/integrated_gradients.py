r"""Post-Hoc Local XAI: Layer Integrated Gradients untuk Multitask IndoBERT-CNN (Bagian 8.4.2).

Menghitung integral gradien logit kelas target (Emosi maupun Sentimen) terhadap
lapisan word embedding sepanjang lintasan lurus dari baseline [PAD] ke input:
    IG_i(x) = (x_i - x'_i) * \int_0^1 (\partial F(x' + \alpha (x - x')) / \partial x_i) d\alpha
"""

from __future__ import annotations

from typing import List

try:
    import torch

    TORCH_AVAILABLE = True
except ImportError:
    TORCH_AVAILABLE = False


def compute_integrated_gradients_attribution(
    model: "torch.nn.Module",
    input_ids: "torch.Tensor",
    attention_mask: "torch.Tensor",
    target_class_idx: int,
    task: str = "emotion",
    steps: int = 24,
    pad_token_id: int = 0,
) -> List[float]:
    """
    Menghitung skor atribusi Integrated Gradients per token untuk kepala 'emotion' atau 'sentiment'.
    Menggunakan interpolasi Riemann pada embedding IndoBERT (memenuhi Completeness & Sensitivity).
    """
    if not TORCH_AVAILABLE:
        return []

    model.eval()
    emb_layer = model.get_input_embeddings()

    with torch.no_grad():
        input_embeds = emb_layer(input_ids)  # (1, L, D)
        baseline_ids = torch.full_like(input_ids, pad_token_id)
        # Pertahankan token [CLS] dan [SEP] pada baseline
        baseline_ids[:, 0] = input_ids[:, 0]
        baseline_embeds = emb_layer(baseline_ids)  # (1, L, D)

    diff = input_embeds - baseline_embeds
    total_gradients = torch.zeros_like(input_embeds)

    logits_key = "logits_emotion" if task == "emotion" else "logits_sentiment"

    for step in range(1, steps + 1):
        alpha = float(step) / float(steps)
        interp_embeds = (baseline_embeds + alpha * diff).detach().requires_grad_(True)
        outputs = model(inputs_embeds=interp_embeds, attention_mask=attention_mask)
        logits = outputs[logits_key]  # (1, C)
        target_logit = logits[0, target_class_idx]

        grads = torch.autograd.grad(
            outputs=target_logit,
            inputs=interp_embeds,
            retain_graph=False,
            create_graph=False,
        )[0]
        total_gradients += grads.detach()

    avg_gradients = total_gradients / float(steps)
    ig_attributions = (diff * avg_gradients).sum(dim=-1).squeeze(0)  # (L,)
    return [float(v) for v in ig_attributions.cpu().tolist()]