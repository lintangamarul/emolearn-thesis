"""Joint Multitask Loss with Hierarchical Sentiment-Emotion Consistency Regularization (Section 8.3).

Formula:
    L_total = lambda_emo * L_emo + lambda_sent * L_sent + lambda_cons * KL(P_sent || M * P_emo)
"""

from __future__ import annotations

from typing import Dict, Optional

try:
    import torch
    import torch.nn as nn
    import torch.nn.functional as F

    TORCH_AVAILABLE = True
except ImportError:
    TORCH_AVAILABLE = False


# Matriks transisi hierarkis M berukuran (3 x 6):
# Urutan Sentimen: [Positif, Netral, Negatif]
# Urutan Emosi:    [Senang, Antusias, Netral, Bingung, Bosan, Frustrasi]
HIERARCHICAL_TRANSITION_MATRIX = [
    [1.0, 1.0, 0.0, 0.0, 0.0, 0.0],  # Positif <- Senang + Antusias
    [0.0, 0.0, 1.0, 0.0, 0.0, 0.0],  # Netral  <- Netral
    [0.0, 0.0, 0.0, 1.0, 1.0, 1.0],  # Negatif <- Bingung + Bosan + Frustrasi
]


if TORCH_AVAILABLE:

    class MultitaskConsistencyLoss(nn.Module):
        """Fungsi objektif gabungan untuk Multitask IndoBERT-CNN (2-Head utama & 3-Head ablasi)."""

        def __init__(
            self,
            lambda_emotion: float = 0.60,
            lambda_sentiment: float = 0.30,
            lambda_consistency: float = 0.10,
            lambda_aspect: float = 0.15,
            label_smoothing: float = 0.05,
            use_uncertainty_weighting: bool = False,
            emotion_class_weights: Optional[torch.Tensor] = None,
            sentiment_class_weights: Optional[torch.Tensor] = None,
        ):
            super().__init__()
            self.lambda_emotion = lambda_emotion
            self.lambda_sentiment = lambda_sentiment
            self.lambda_consistency = lambda_consistency
            self.lambda_aspect = lambda_aspect
            self.use_uncertainty_weighting = use_uncertainty_weighting

            self.ce_emotion = nn.CrossEntropyLoss(
                weight=emotion_class_weights,
                label_smoothing=label_smoothing,
            )
            self.ce_sentiment = nn.CrossEntropyLoss(
                weight=sentiment_class_weights,
                label_smoothing=label_smoothing,
            )
            self.ce_aspect = nn.CrossEntropyLoss(label_smoothing=label_smoothing)

            self.register_buffer(
                "transition_matrix",
                torch.tensor(HIERARCHICAL_TRANSITION_MATRIX, dtype=torch.float32),
            )

            if use_uncertainty_weighting:
                # Homoscedastic uncertainty log-variance parameters (Kendall et al., 2018)
                self.log_var_emotion = nn.Parameter(torch.zeros(1))
                self.log_var_sentiment = nn.Parameter(torch.zeros(1))

        def compute_consistency_kl(
            self,
            logits_sentiment: torch.Tensor,
            logits_emotion: torch.Tensor,
        ) -> torch.Tensor:
            """Menghitung KL(P_sent || M * P_emo) agar kepala Sentimen & Emosi konsisten."""
            probs_emo = F.softmax(logits_emotion, dim=-1)  # (B, 6)
            mapped_sent = torch.matmul(probs_emo, self.transition_matrix.t())  # (B, 3)
            mapped_sent = torch.clamp(mapped_sent, min=1e-7, max=1.0)

            log_probs_sent = F.log_softmax(logits_sentiment, dim=-1)  # (B, 3)
            # F.kl_div mengharapkan input=log_probs, target=probs
            kl = F.kl_div(log_probs_sent, mapped_sent, reduction="batchmean")
            return kl

        def forward(
            self,
            logits_sentiment: torch.Tensor,
            logits_emotion: torch.Tensor,
            targets_sentiment: torch.Tensor,
            targets_emotion: torch.Tensor,
            logits_aspect: Optional[torch.Tensor] = None,
            targets_aspect: Optional[torch.Tensor] = None,
        ) -> Dict[str, torch.Tensor]:
            loss_emo = self.ce_emotion(logits_emotion, targets_emotion)
            loss_sent = self.ce_sentiment(logits_sentiment, targets_sentiment)
            loss_cons = self.compute_consistency_kl(logits_sentiment, logits_emotion)

            if self.use_uncertainty_weighting:
                prec_emo = torch.exp(-self.log_var_emotion)
                prec_sent = torch.exp(-self.log_var_sentiment)
                total = (
                    prec_emo * loss_emo
                    + self.log_var_emotion
                    + prec_sent * loss_sent
                    + self.log_var_sentiment
                    + self.lambda_consistency * loss_cons
                )
            else:
                total = (
                    self.lambda_emotion * loss_emo
                    + self.lambda_sentiment * loss_sent
                    + self.lambda_consistency * loss_cons
                )

            out = {
                "loss_total": total,
                "loss_emotion": loss_emo.detach(),
                "loss_sentiment": loss_sent.detach(),
                "loss_consistency": loss_cons.detach(),
            }

            if logits_aspect is not None and targets_aspect is not None:
                loss_asp = self.ce_aspect(logits_aspect, targets_aspect)
                out["loss_total"] = out["loss_total"] + self.lambda_aspect * loss_asp
                out["loss_aspect"] = loss_asp.detach()

            return out

