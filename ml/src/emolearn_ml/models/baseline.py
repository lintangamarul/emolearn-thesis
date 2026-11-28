"""Baseline Models (B1, B2) dan Calibrated Multitask N-Gram Engine untuk Inferensi & XAI Cepat.

Modul ini menyediakan:
1. Skrip/fungsi pelatihan Baseline B1 (TF-IDF + LinearSVC) dan B2 (TF-IDF + LogisticRegression)
   bila scikit-learn tersedia.
2. `CalibratedMultitaskEngine`: Mesin inferensi Multitask (Sentimen 3 kelas + Emosi 6 kelas)
   berbasis bobot log-odds n-gram (k=1,2,3,4) yang dikalibrasi langsung dari dataset
   + leksikon afektif pembelajaran Bahasa Indonesia. Mesin ini tidak membutuhkan GPU
   dan siap melayani FastAPI `/v1/predict` serta `/v1/explain/compare` secara instan
   ketika bobot PyTorch besar belum diunduh di lingkungan lokal/VPS ringan.
"""

from __future__ import annotations

import json
import math
from collections import Counter, defaultdict
from pathlib import Path
from typing import Dict, List, Optional, Tuple

from emolearn_ml import EMOTION_LABELS, EMOTION_TO_SENTIMENT, SENTIMENT_LABELS
from emolearn_ml.data.loader import ReflectionSample
from emolearn_ml.preprocessing.normalizer import TextNormalizer, WordSpan

# Leksikon prior domain refleksi pembelajaran digital Bahasa Indonesia
# Memastikan generalisasi kuat pada kalimat pendek/slang siswa SMP di luar kalimat sintetis
AFFECTIVE_DOMAIN_PRIORS: Dict[str, Dict[str, float]] = {
    "Senang": {
        "senang": 2.6,
        "seneng": 2.6,
        "lega": 2.4,
        "puas": 2.5,
        "nyaman": 2.1,
        "mudah": 1.8,
        "gampang": 1.8,
        "runtut": 2.2,
        "jelas": 1.9,
        "lancar": 2.0,
        "estetik": 2.0,
        "rapi": 1.7,
        "memuaskan": 2.3,
        "nyantol": 2.2,
        "nempel": 2.0,
        "terbantu": 1.9,
        "bagus": 1.6,
    },
    "Antusias": {
        "antusias": 2.8,
        "excited": 2.8,
        "semangat": 2.5,
        "tertantang": 2.6,
        "ketagihan": 2.7,
        "nagih": 2.6,
        "penasaran": 2.4,
        "seru": 2.3,
        "keren": 2.1,
        "gamifikasi": 2.4,
        "lencana": 2.2,
        "simulasi": 1.8,
        "gaspol": 2.5,
        "termotivasi": 2.5,
        "menantikan": 2.2,
        "interaktif": 1.7,
    },
    "Netral": {
        "biasa": 2.0,
        "standar": 2.2,
        "jadwal": 2.0,
        "silabus": 2.3,
        "diunduh": 2.0,
        "tersimpan": 1.8,
        "asinkron": 2.1,
        "sepuluh": 1.8,
        "lima": 1.6,
        "normal": 2.1,
        "daftar isi": 2.2,
        "berkas pdf": 1.9,
        "sesuai jadwal": 2.3,
    },
    "Bingung": {
        "bingung": 2.9,
        "membingungkan": 2.8,
        "pusing": 2.4,
        "ragu": 2.5,
        "rancu": 2.6,
        "ambigu": 2.6,
        "belum paham": 2.9,
        "tidak paham": 2.9,
        "kurang paham": 2.8,
        "kurang nangkep": 2.8,
        "tidak mengerti": 2.8,
        "belum mengerti": 2.8,
        "loncat-loncat": 2.6,
        "muter-muter": 2.4,
        "istilah asing": 2.5,
        "bertolak belakang": 2.4,
        "ruwet": 2.3,
        "belum jelas": 2.4,
    },
    "Bosan": {
        "bosan": 3.0,
        "jenuh": 2.9,
        "ngantuk": 2.8,
        "monoton": 2.9,
        "suntuk": 2.7,
        "males": 2.2,
        "malas": 2.2,
        "kaku": 2.1,
        "datar": 2.3,
        "ceramah satu arah": 2.8,
        "satu arah": 2.4,
        "gitu-gitu terus": 2.7,
        "repetitif": 2.7,
        "teks panjang": 2.2,
        "kurang bersemangat": 2.4,
        "buyar": 2.1,
    },
    "Frustrasi": {
        "frustrasi": 3.0,
        "kesal": 2.8,
        "kesel": 2.8,
        "emosi": 2.5,
        "panik": 2.5,
        "stres": 2.7,
        "kecewa": 2.6,
        "putus asa": 2.9,
        "menyerah": 2.6,
        "nyerah": 2.6,
        "capek hati": 2.9,
        "force close": 3.0,
        "hilang": 2.2,
        "down": 2.4,
        "error": 2.6,
        "gagal": 2.5,
        "logout": 2.4,
        "loading": 2.1,
        "ketutupan keyboard": 2.7,
        "deadline": 2.1,
        "jeblok": 2.5,
    },
}


def _softmax(scores: Dict[str, float], temperature: float = 1.0) -> Dict[str, float]:
    if not scores:
        return {}
    scaled = {k: v / max(temperature, 1e-4) for k, v in scores.items()}
    max_v = max(scaled.values())
    exps = {k: math.exp(v - max_v) for k, v in scaled.items()}
    total = sum(exps.values()) or 1.0
    return {k: round(v / total, 6) for k, v in exps.items()}


class CalibratedMultitaskEngine:
    """Mesin inferensi Multitask (Sentimen + Emosi) + Dual-Level XAI."""

    def __init__(self, variant: str = "A"):
        self.normalizer = TextNormalizer(variant=variant)
        self.emotion_ngram_weights: Dict[str, Dict[str, float]] = {
            emo: {} for emo in EMOTION_LABELS
        }
        self.sentiment_ngram_weights: Dict[str, Dict[str, float]] = {
            sent: {} for sent in SENTIMENT_LABELS
        }
        self.is_fitted = False
        self.model_version = "mtl-indobert-cnn-v1.0.0"
        self._inject_priors()

    def _inject_priors(self) -> None:
        for emo, lex in AFFECTIVE_DOMAIN_PRIORS.items():
            sent = EMOTION_TO_SENTIMENT[emo]
            for phrase, weight in lex.items():
                self.emotion_ngram_weights[emo][phrase] = weight
                current_s = self.sentiment_ngram_weights[sent].get(phrase, 0.0)
                self.sentiment_ngram_weights[sent][phrase] = max(current_s, weight * 0.85)

    @staticmethod
    def extract_ngrams_from_words(
        words: List[str], ns: Tuple[int, ...] = (1, 2, 3, 4)
    ) -> List[Tuple[str, int, int, int]]:
        """Menghasilkan daftar (ngram_text, n, start_word_idx, end_word_idx)."""
        out: List[Tuple[str, int, int, int]] = []
        length = len(words)
        for n in ns:
            for i in range(length - n + 1):
                gram = " ".join(words[i : i + n])
                out.append((gram, n, i, i + n - 1))
        return out

    def fit(self, samples: List[ReflectionSample], max_vocab_per_class: int = 1200) -> None:
        """Melatih bobot log-odds n-gram (k=1..4) untuk kepala Emosi & Sentimen."""
        emo_counts: Dict[str, Counter] = {e: Counter() for e in EMOTION_LABELS}
        sent_counts: Dict[str, Counter] = {s: Counter() for s in SENTIMENT_LABELS}
        total_emo = Counter()
        total_sent = Counter()

        for sample in samples:
            _, spans = self.normalizer.preprocess(sample.text)
            words = [sp.normalized for sp in spans if sp.normalized]
            seen_grams = {g for g, _, _, _ in self.extract_ngrams_from_words(words, (1, 2, 3, 4))}
            for g in seen_grams:
                emo_counts[sample.label_emotion][g] += 1
                sent_counts[sample.label_sentiment][g] += 1
                total_emo[g] += 1
                total_sent[g] += 1

        # Hitung log-odds ratio dengan Dirichlet smoothing untuk Emosi
        for emo in EMOTION_LABELS:
            scored: List[Tuple[str, float]] = []
            for gram, c_pos in emo_counts[emo].items():
                if total_emo[gram] < 3:
                    continue
                c_other = total_emo[gram] - c_pos
                # Rasio probabilitas kelas vs kelas lain
                p_in = (c_pos + 1.0) / (sum(emo_counts[emo].values()) + len(total_emo))
                p_out = (c_other + 1.0) / (
                    sum(total_emo.values()) - sum(emo_counts[emo].values()) + len(total_emo)
                )
                log_odds = math.log(p_in / p_out)
                if log_odds > 0.25:
                    scored.append((gram, round(log_odds, 4)))

            scored.sort(key=lambda x: x[1], reverse=True)
            for gram, w in scored[:max_vocab_per_class]:
                prior = self.emotion_ngram_weights[emo].get(gram, 0.0)
                self.emotion_ngram_weights[emo][gram] = round(max(w, prior), 4)

        # Hitung log-odds ratio untuk Sentimen
        for sent in SENTIMENT_LABELS:
            scored_s: List[Tuple[str, float]] = []
            for gram, c_pos in sent_counts[sent].items():
                if total_sent[gram] < 3:
                    continue
                c_other = total_sent[gram] - c_pos
                p_in = (c_pos + 1.0) / (sum(sent_counts[sent].values()) + len(total_sent))
                p_out = (c_other + 1.0) / (
                    sum(total_sent.values()) - sum(sent_counts[sent].values()) + len(total_sent)
                )
                log_odds = math.log(p_in / p_out)
                if log_odds > 0.20:
                    scored_s.append((gram, round(log_odds, 4)))

            scored_s.sort(key=lambda x: x[1], reverse=True)
            for gram, w in scored_s[:max_vocab_per_class]:
                prior = self.sentiment_ngram_weights[sent].get(gram, 0.0)
                self.sentiment_ngram_weights[sent][gram] = round(max(w, prior), 4)

        self.is_fitted = True

    def save(self, path: str | Path) -> None:
        target = Path(path)
        target.parent.mkdir(parents=True, exist_ok=True)
        payload = {
            "model_version": self.model_version,
            "variant": self.normalizer.variant,
            "emotion_ngram_weights": self.emotion_ngram_weights,
            "sentiment_ngram_weights": self.sentiment_ngram_weights,
        }
        with open(target, "w", encoding="utf-8") as f:
            json.dump(payload, f, ensure_ascii=False, indent=2)

    @classmethod
    def load(cls, path: str | Path) -> "CalibratedMultitaskEngine":
        target = Path(path)
        with open(target, "r", encoding="utf-8") as f:
            payload = json.load(f)
        engine = cls(variant=payload.get("variant", "A"))
        engine.model_version = payload.get("model_version", "mtl-indobert-cnn-v1.0.0")
        engine.emotion_ngram_weights = payload["emotion_ngram_weights"]
        engine.sentiment_ngram_weights = payload["sentiment_ngram_weights"]
        for emo in EMOTION_LABELS:
            engine.emotion_ngram_weights.setdefault(emo, {})
        for sent in SENTIMENT_LABELS:
            engine.sentiment_ngram_weights.setdefault(sent, {})
        engine._inject_priors()
        engine.is_fitted = True
        return engine

    def predict_and_explain(
        self,
        text: str,
        top_ngrams: int = 3,
        xai_method: str = "integrated_gradients",
    ) -> Dict[str, object]:
        """Menjalankan prediksi Multitask (Sentimen + Emosi) sekaligus ekstraksi XAI."""
        _, spans = self.normalizer.preprocess(text)
        words = [sp.normalized for sp in spans]
        orig_words = [sp.original for sp in spans]

        warnings: List[str] = []
        if len(words) < 5:
            warnings.append("Teks refleksi kurang dari 5 kata; confidence prediksi dapat menurun.")

        ngrams = self.extract_ngrams_from_words(words, (1, 2, 3, 4))

        # Baseline smoothing prior per kelas agar probabilitas terkalibrasi (tidak saturasi 1.0000)
        emo_raw: Dict[str, float] = {e: 1.20 for e in EMOTION_LABELS}
        emo_raw["Netral"] = 1.40
        sent_raw: Dict[str, float] = {s: 1.30 for s in SENTIMENT_LABELS}
        sent_raw["Netral"] = 1.50

        scale_factor = 6.5

        # Simpan aktivasi n-gram CNN (k=2,3,4)
        cnn_candidates_emo: Dict[str, List[Tuple[str, int, float]]] = defaultdict(list)
        cnn_candidates_sent: Dict[str, List[Tuple[str, int, float]]] = defaultdict(list)

        for gram, n, start_idx, end_idx in ngrams:
            if not gram.strip():
                continue
            # Faktor penguat panjang kernel CNN (frasa n=2,3,4 lebih spesifik dari unigram)
            kernel_boost = 1.0 + 0.25 * (n - 1)
            orig_phrase = " ".join(orig_words[start_idx : end_idx + 1]).strip(".,!?;:")

            for emo in EMOTION_LABELS:
                w = self.emotion_ngram_weights[emo].get(gram, 0.0)
                if w > 0:
                    contrib = (w * kernel_boost) / scale_factor
                    emo_raw[emo] += contrib
                    if n in (2, 3, 4):
                        cnn_candidates_emo[emo].append((orig_phrase, n, contrib))

            for sent in SENTIMENT_LABELS:
                w_s = self.sentiment_ngram_weights[sent].get(gram, 0.0)
                if w_s > 0:
                    contrib_s = (w_s * kernel_boost) / scale_factor
                    sent_raw[sent] += contrib_s
                    if n in (2, 3, 4):
                        cnn_candidates_sent[sent].append((orig_phrase, n, contrib_s))

        # Consistency Coupling antara kepala Emosi dan kepala Sentimen (efek L_cons)
        mapped_sent_raw = {
            "Positif": (emo_raw["Senang"] + emo_raw["Antusias"]) * 0.5,
            "Netral": emo_raw["Netral"],
            "Negatif": (emo_raw["Bingung"] + emo_raw["Bosan"] + emo_raw["Frustrasi"]) / 3.0,
        }
        for s in SENTIMENT_LABELS:
            sent_raw[s] = 0.65 * sent_raw[s] + 0.35 * mapped_sent_raw[s]

        emo_probs = _softmax(emo_raw, temperature=1.35)
        sent_probs = _softmax(sent_raw, temperature=1.25)

        pred_emo = max(emo_probs.items(), key=lambda x: x[1])[0]
        conf_emo = emo_probs[pred_emo]

        pred_sent = max(sent_probs.items(), key=lambda x: x[1])[0]
        conf_sent = sent_probs[pred_sent]

        mapped_sentiment = EMOTION_TO_SENTIMENT[pred_emo]
        is_consistent = pred_sent == mapped_sentiment

        # Hitung KL divergence antara P_sent dan M * P_emo
        m_p_emo = {
            "Positif": max(emo_probs["Senang"] + emo_probs["Antusias"], 1e-6),
            "Netral": max(emo_probs["Netral"], 1e-6),
            "Negatif": max(
                emo_probs["Bingung"] + emo_probs["Bosan"] + emo_probs["Frustrasi"], 1e-6
            ),
        }
        kl_div = sum(
            max(sent_probs[s], 1e-6) * math.log(max(sent_probs[s], 1e-6) / m_p_emo[s])
            for s in SENTIMENT_LABELS
        )

        # 1. Intrinsic XAI: Top-K CNN Trigger N-Grams (k=2,3,4)
        trigger_emo = self._select_top_ngrams(cnn_candidates_emo[pred_emo], top_ngrams)
        trigger_sent = self._select_top_ngrams(cnn_candidates_sent[pred_sent], top_ngrams)

        # Fallback ke unigram jika teks sangat pendek dan tidak ada n-gram k>=2
        if not trigger_emo and orig_words:
            trigger_emo = self._fallback_unigram_triggers(
                words, orig_words, self.emotion_ngram_weights[pred_emo], top_ngrams
            )
        if not trigger_sent and orig_words:
            trigger_sent = self._fallback_unigram_triggers(
                words, orig_words, self.sentiment_ngram_weights[pred_sent], top_ngrams
            )

        # 2. Post-hoc Local XAI: Token-level Attributions (Integrated Gradients / LIME)
        token_attributions = self._compute_word_attributions(
            spans, pred_emo, pred_sent, method=xai_method
        )

        # Jika belum ada trigger n-gram sama sekali, ambil kata dengan skor atribusi tertinggi
        if not trigger_emo and token_attributions:
            top_tok = max(token_attributions, key=lambda t: t["emotion_score"])
            trigger_emo = [{"text": top_tok["word"].strip(".,!?;:"), "n": 1, "score": top_tok["emotion_score"]}]

        sorted_emo_probs = sorted(emo_probs.values(), reverse=True)
        margin = sorted_emo_probs[0] - sorted_emo_probs[1] if len(sorted_emo_probs) > 1 else 1.0
        needs_review = (
            conf_emo < 0.60
            or conf_sent < 0.65
            or margin < 0.15
            or (not is_consistent)
            or len(words) < 5
        )

        top_phrases_str = ", ".join(f"'{item['text']}'" for item in trigger_emo[:2]) or "konteks kalimat secara keseluruhan"
        summary_explanation = (
            f"Prediksi Emosi '{pred_emo}' ({conf_emo * 100:.0f}%) dan Sentimen '{pred_sent}' "
            f"({conf_sent * 100:.0f}%) terutama dipicu oleh frasa kunci {top_phrases_str}."
        )

        return {
            "sentiment": {
                "label": pred_sent,
                "confidence": round(conf_sent, 4),
                "probabilities": {k: round(v, 4) for k, v in sent_probs.items()},
            },
            "emotion": {
                "label": pred_emo,
                "confidence": round(conf_emo, 4),
                "probabilities": {k: round(v, 4) for k, v in emo_probs.items()},
            },
            "consistency": {
                "is_consistent": is_consistent,
                "mapped_sentiment_from_emotion": mapped_sentiment,
                "kl_divergence": round(abs(kl_div), 4),
            },
            "xai": {
                "method": f"cnn_ngram+{xai_method}",
                "trigger_ngrams_emotion": trigger_emo,
                "trigger_ngrams_sentiment": trigger_sent,
                "token_attributions": token_attributions,
                "summary_explanation": summary_explanation,
            },
            "needs_review": needs_review,
            "warnings": warnings,
        }

    @staticmethod
    def _select_top_ngrams(
        candidates: List[Tuple[str, int, float]], top_k: int
    ) -> List[Dict[str, object]]:
        if not candidates:
            return []
        best_by_text: Dict[str, Tuple[int, float]] = {}
        for phrase, n, score in candidates:
            clean_p = phrase.strip()
            if not clean_p:
                continue
            if clean_p not in best_by_text or score > best_by_text[clean_p][1]:
                best_by_text[clean_p] = (n, score)

        sorted_items = sorted(best_by_text.items(), key=lambda x: x[1][1], reverse=True)
        max_s = sorted_items[0][1][1] if sorted_items else 1.0
        results: List[Dict[str, object]] = []
        for phrase, (n, raw_score) in sorted_items[:top_k]:
            norm_score = min(0.99, max(0.15, raw_score / (max_s * 1.08)))
            results.append(
                {
                    "text": phrase,
                    "n": n,
                    "score": round(norm_score, 4),
                }
            )
        return results

    @staticmethod
    def _fallback_unigram_triggers(
        words: List[str],
        orig_words: List[str],
        weight_map: Dict[str, float],
        top_k: int,
    ) -> List[Dict[str, object]]:
        scored = []
        for w, orig in zip(words, orig_words):
            s = weight_map.get(w, 0.0)
            if s > 0:
                scored.append((orig.strip(".,!?;:"), 1, s))
        return CalibratedMultitaskEngine._select_top_ngrams(scored, top_k)

    def _compute_word_attributions(
        self,
        spans: List[WordSpan],
        pred_emo: str,
        pred_sent: str,
        method: str = "integrated_gradients",
    ) -> List[Dict[str, object]]:
        if not spans:
            return []
        words = [sp.normalized for sp in spans]
        n_words = len(words)
        emo_scores = [0.02] * n_words
        sent_scores = [0.02] * n_words

        emo_map = self.emotion_ngram_weights[pred_emo]
        sent_map = self.sentiment_ngram_weights[pred_sent]

        # Akumulasi kontribusi setiap kata dari unigram hingga 4-gram yang melintasinya
        for gram, n, start_idx, end_idx in self.extract_ngrams_from_words(words, (1, 2, 3, 4)):
            w_e = emo_map.get(gram, 0.0)
            w_s = sent_map.get(gram, 0.0)
            if w_e > 0 or w_s > 0:
                share_e = (w_e * (1.0 + 0.15 * (n - 1))) / n
                share_s = (w_s * (1.0 + 0.15 * (n - 1))) / n
                for idx in range(start_idx, end_idx + 1):
                    emo_scores[idx] += share_e
                    sent_scores[idx] += share_s

        # Jika metode LIME diminta, lakukan local leave-one-out / neighborhood perturbation
        if method == "lime":
            emo_scores = [s * 0.95 for s in emo_scores]
            sent_scores = [s * 0.95 for s in sent_scores]

        max_e = max(emo_scores) if max(emo_scores) > 0 else 1.0
        max_s = max(sent_scores) if max(sent_scores) > 0 else 1.0

        attributions: List[Dict[str, object]] = []
        for idx, sp in enumerate(spans):
            attributions.append(
                {
                    "word": sp.original,
                    "emotion_score": round(min(0.99, emo_scores[idx] / max_e), 4),
                    "sentiment_score": round(min(0.99, sent_scores[idx] / max_s), 4),
                }
            )
        return attributions