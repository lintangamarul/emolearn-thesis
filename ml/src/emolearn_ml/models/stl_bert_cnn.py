"""Model Pembanding Deep Learning Single-Task (Baseline B3 & B4 - Bagian 8.5).

- B3: SingleTaskIndoBERTLinear (IndoBERT + Linear Head pada [CLS] / mean pooling, tanpa CNN)
- B4: SingleTaskIndoBERTCNN (IndoBERT + Multi-Kernel 1D-CNN untuk 1 tugas tunggal)
"""

from __future__ import annotations

from typing import Tuple

try:
    import torch
    import torch.nn as nn
    from transformers import AutoModel

    from .mtl_bert_cnn import ClassificationHead, MultiKernelConv1DBlock

    TORCH_AVAILABLE = True
except ImportError:
    TORCH_AVAILABLE = False


if TORCH_AVAILABLE:

    class SingleTaskIndoBERTLinear(nn.Module):
        """Baseline B3: IndoBERT fine-tune dengan kepala linear tunggal (tanpa CNN)."""

        def __init__(
            self,
            pretrained_model_name: str = "indobenchmark/indobert-base-p1",
            num_classes: int = 6,
            dropout: float = 0.3,
        ):
            super().__init__()
            self.bert = AutoModel.from_pretrained(pretrained_model_name)
            hidden_size = self.bert.config.hidden_size
            self.dropout = nn.Dropout(dropout)
            self.classifier = nn.Linear(hidden_size, num_classes)

        def forward(
            self,
            input_ids: torch.Tensor,
            attention_mask: torch.Tensor,
        ) -> torch.Tensor:
            outputs = self.bert(input_ids=input_ids, attention_mask=attention_mask)
            cls_repr = outputs.last_hidden_state[:, 0, :]
            return self.classifier(self.dropout(cls_repr))

    class SingleTaskIndoBERTCNN(nn.Module):
        """Baseline B4: IndoBERT + 1D-CNN Single-Task (dilatih terpisah untuk Sentimen & Emosi)."""

        def __init__(
            self,
            pretrained_model_name: str = "indobenchmark/indobert-base-p1",
            num_classes: int = 6,
            kernel_sizes: Tuple[int, ...] = (2, 3, 4),
            num_filters: int = 128,
            head_hidden_dim: int = 128,
            dropout: float = 0.3,
        ):
            super().__init__()
            self.bert = AutoModel.from_pretrained(pretrained_model_name)
            hidden_size = self.bert.config.hidden_size
            self.emb_dropout = nn.Dropout(0.2)
            self.cnn = MultiKernelConv1DBlock(hidden_size, num_filters, kernel_sizes)
            self.head = ClassificationHead(
                self.cnn.output_dim, head_hidden_dim, num_classes, dropout
            )

        def forward(
            self,
            input_ids: torch.Tensor,
            attention_mask: torch.Tensor,
        ) -> torch.Tensor:
            outputs = self.bert(input_ids=input_ids, attention_mask=attention_mask)
            seq = self.emb_dropout(outputs.last_hidden_state)
            pooled, _ = self.cnn(seq)
            return self.head(pooled)

