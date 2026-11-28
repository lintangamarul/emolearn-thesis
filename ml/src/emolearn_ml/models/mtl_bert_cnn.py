"""Arsitektur Utama: Multitask IndoBERT-CNN Berbasis Explainable AI (Section 8.3, RM 1).

Mendukung:
1. Shared IndoBERT Contextual Encoder (last_hidden_state: B x L x 768)
2. Multi-Kernel 1D-CNN (k = 2, 3, 4) dengan ekstraksi nilai aktivasi & indeks argmax untuk Intrinsic XAI
3. Dual Classification Heads:
   - Head 1: Analisis Sentimen (3 kelas: Positif, Netral, Negatif)
   - Head 2: Deteksi Emosi (6 kelas: Senang, Antusias, Netral, Bingung, Bosan, Frustrasi)
4. Opsional Head 3 (Ablasi Q19): Klasifikasi Dimensi Interaksi Pembelajaran (4 kelas)
"""

from __future__ import annotations

from typing import Dict, List, Optional, Tuple

try:
    import torch
    import torch.nn as nn
    import torch.nn.functional as F
    from transformers import AutoConfig, AutoModel

    TORCH_AVAILABLE = True
except ImportError:
    TORCH_AVAILABLE = False


if TORCH_AVAILABLE:

    class MultiKernelConv1DBlock(nn.Module):
        """Blok 1D-CNN multi-kernel (k=2,3,4) yang menyimpan jejak aktivasi n-gram untuk XAI."""

        def __init__(
            self,
            in_channels: int = 768,
            num_filters: int = 128,
            kernel_sizes: Tuple[int, ...] = (2, 3, 4),
        ):
            super().__init__()
            self.kernel_sizes = tuple(kernel_sizes)
            self.num_filters = num_filters
            self.convs = nn.ModuleList(
                [
                    nn.Conv1d(
                        in_channels=in_channels,
                        out_channels=num_filters,
                        kernel_size=k,
                        padding=0,
                    )
                    for k in self.kernel_sizes
                ]
            )

        @property
        def output_dim(self) -> int:
            return self.num_filters * len(self.kernel_sizes)

        def forward(
            self, sequence_output: torch.Tensor
        ) -> Tuple[torch.Tensor, List[Dict[str, torch.Tensor]]]:
            """
            Args:
                sequence_output: Tensor (B, L, D) dari IndoBERT last_hidden_state
            Returns:
                pooled_concat: Tensor (B, num_filters * len(kernel_sizes))
                xai_traces: List dict per kernel berisi max_values (B, F) dan argmax_indices (B, F)
            """
            # Transpose ke (B, D, L) untuk Conv1d
            x = sequence_output.transpose(1, 2)
            pooled_outputs: List[torch.Tensor] = []
            xai_traces: List[Dict[str, torch.Tensor]] = []

            for k, conv in zip(self.kernel_sizes, self.convs):
                # Jika panjang sekuens lebih pendek dari kernel, beri padding kanan
                if x.size(-1) < k:
                    x_padded = F.pad(x, (0, k - x.size(-1)))
                else:
                    x_padded = x

                act = F.relu(conv(x_padded))  # (B, F, L - k + 1)
                max_vals, argmax_idx = torch.max(act, dim=-1)  # (B, F)
                pooled_outputs.append(max_vals)
                xai_traces.append(
                    {
                        "kernel_size": k,
                        "max_activations": max_vals,
                        "argmax_positions": argmax_idx,
                        "activation_map": act,
                    }
                )

            pooled_concat = torch.cat(pooled_outputs, dim=-1)  # (B, 384)
            return pooled_concat, xai_traces

    class ClassificationHead(nn.Module):
        """Kepala klasifikasi 2-lapis dengan akses bobot efektif untuk atribusi filter CNN."""

        def __init__(self, in_dim: int, hidden_dim: int, num_classes: int, dropout: float = 0.3):
            super().__init__()
            self.dropout1 = nn.Dropout(dropout)
            self.fc1 = nn.Linear(in_dim, hidden_dim)
            self.dropout2 = nn.Dropout(dropout)
            self.fc2 = nn.Linear(hidden_dim, num_classes)

        def forward(self, features: torch.Tensor) -> torch.Tensor:
            h = F.relu(self.fc1(self.dropout1(features)))
            logits = self.fc2(self.dropout2(h))
            return logits

        def effective_filter_weights(self) -> torch.Tensor:
            """Menghitung aproksimasi bobot linear efektif (num_classes, in_dim) untuk XAI CNN."""
            with torch.no_grad():
                return torch.matmul(self.fc2.weight, self.fc1.weight)

    class MultitaskIndoBERTCNN(nn.Module):
        """Model H1: Multitask IndoBERT-CNN untuk Analisis Sentimen dan Deteksi Emosi Siswa."""

        def __init__(
            self,
            pretrained_model_name: str = "indobenchmark/indobert-base-p1",
            num_sentiment_classes: int = 3,
            num_emotion_classes: int = 6,
            num_aspect_classes: int = 4,
            enable_aspect_head: bool = False,
            kernel_sizes: Tuple[int, ...] = (2, 3, 4),
            num_filters: int = 128,
            head_hidden_dim: int = 128,
            embedding_dropout: float = 0.2,
            classifier_dropout: float = 0.3,
            task_specific_cnn: bool = False,
            freeze_bert: bool = False,
            use_random_config_if_offline: bool = False,
        ):
            super().__init__()
            self.enable_aspect_head = enable_aspect_head
            self.task_specific_cnn = task_specific_cnn
            self.kernel_sizes = tuple(kernel_sizes)
            self.num_filters = num_filters

            if use_random_config_if_offline:
                config = AutoConfig.for_model(
                    "bert",
                    vocab_size=30522,
                    hidden_size=768,
                    num_hidden_layers=2,
                    num_attention_heads=4,
                    intermediate_size=1024,
                )
                self.bert = AutoModel.from_config(config)
            else:
                self.bert = AutoModel.from_pretrained(pretrained_model_name)

            if freeze_bert:
                for param in self.bert.parameters():
                    param.requires_grad = False

            hidden_size = self.bert.config.hidden_size
            self.emb_dropout = nn.Dropout(embedding_dropout)

            if task_specific_cnn:
                self.cnn_sentiment = MultiKernelConv1DBlock(hidden_size, num_filters, kernel_sizes)
                self.cnn_emotion = MultiKernelConv1DBlock(hidden_size, num_filters, kernel_sizes)
                cnn_out_dim = self.cnn_emotion.output_dim
            else:
                self.shared_cnn = MultiKernelConv1DBlock(hidden_size, num_filters, kernel_sizes)
                cnn_out_dim = self.shared_cnn.output_dim

            self.sentiment_head = ClassificationHead(
                cnn_out_dim, head_hidden_dim, num_sentiment_classes, classifier_dropout
            )
            self.emotion_head = ClassificationHead(
                cnn_out_dim, head_hidden_dim, num_emotion_classes, classifier_dropout
            )
            if enable_aspect_head:
                self.aspect_head = ClassificationHead(
                    cnn_out_dim, head_hidden_dim, num_aspect_classes, classifier_dropout
                )

        def get_input_embeddings(self) -> nn.Module:
            return self.bert.get_input_embeddings()

        def forward(
            self,
            input_ids: Optional[torch.Tensor] = None,
            attention_mask: Optional[torch.Tensor] = None,
            inputs_embeds: Optional[torch.Tensor] = None,
            return_xai_traces: bool = False,
        ) -> Dict[str, object]:
            bert_outputs = self.bert(
                input_ids=input_ids,
                attention_mask=attention_mask,
                inputs_embeds=inputs_embeds,
            )
            seq_output = self.emb_dropout(bert_outputs.last_hidden_state)  # (B, L, 768)

            if self.task_specific_cnn:
                feat_sent, traces_sent = self.cnn_sentiment(seq_output)
                feat_emo, traces_emo = self.cnn_emotion(seq_output)
                shared_feat = feat_emo
            else:
                shared_feat, traces_emo = self.shared_cnn(seq_output)
                feat_sent = shared_feat
                feat_emo = shared_feat
                traces_sent = traces_emo

            logits_sentiment = self.sentiment_head(feat_sent)
            logits_emotion = self.emotion_head(feat_emo)

            result: Dict[str, object] = {
                "logits_sentiment": logits_sentiment,
                "logits_emotion": logits_emotion,
                "shared_features": shared_feat,
            }

            if self.enable_aspect_head:
                result["logits_aspect"] = self.aspect_head(shared_feat)

            if return_xai_traces:
                result["xai_traces_emotion"] = traces_emo
                result["xai_traces_sentiment"] = traces_sent
                result["sequence_output"] = seq_output

            return result

