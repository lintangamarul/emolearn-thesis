"""Text Normalizer with Word-Boundary Slang Normalization and Offset Tracking (Section 8.2)."""

from __future__ import annotations

import re
from dataclasses import dataclass
from typing import Dict, List, Tuple

# Kamus normalisasi slang bahasa siswa SMP (diterapkan hanya dengan batas kata \b)
SLANG_DICTIONARY: Dict[str, str] = {
    "gak": "tidak",
    "ga": "tidak",
    "nggak": "tidak",
    "enggak": "tidak",
    "kagak": "tidak",
    "bgt": "banget",
    "bangett": "banget",
    "udah": "sudah",
    "udh": "sudah",
    "blm": "belum",
    "krn": "karena",
    "karna": "karena",
    "yg": "yang",
    "dgn": "dengan",
    "dg": "dengan",
    "sm": "sama",
    "tp": "tetapi",
    "tpi": "tetapi",
    "kalo": "kalau",
    "kl": "kalau",
    "bikin": "membuat",
    "cepet": "cepat",
    "bener": "benar",
    "beneran": "benaran",
    "ngerti": "mengerti",
    "paham": "paham",
    "gabut": "bosan",
    "bosen": "bosan",
    "kesel": "kesal",
    "nyerah": "menyerah",
    "eror": "error",
    "lemot": "lambat",
}

# Daftar kata negasi yang WAJIB dipertahankan walau pada Varian B (stopword removal)
NEGATION_WORDS = {"tidak", "bukan", "belum", "jangan", "kurang", "tanpa", "anti"}

# Daftar stopword umum Bahasa Indonesia (hanya dihapus pada Varian B, kecuali negasi)
INDONESIAN_STOPWORDS = {
    "yang",
    "di",
    "ke",
    "dari",
    "pada",
    "dalam",
    "untuk",
    "dengan",
    "dan",
    "atau",
    "ini",
    "itu",
    "tersebut",
    "adalah",
    "sebagai",
    "oleh",
    "juga",
    "karena",
    "jika",
    "kalau",
    "saat",
    "waktu",
    "ketika",
    "setelah",
    "selama",
    "saya",
    "aku",
    "kami",
    "kita",
    "hari",
    "tadi",
}


@dataclass
class WordSpan:
    """Merepresentasikan satu kata asli beserta bentuk ternormalisasi dan posisi karakternya."""

    original: str
    normalized: str
    start_char: int
    end_char: int


class TextNormalizer:
    """Pipeline preprocessing teks refleksi siswa (Selaras Tabel 3.5 Bab 3).

    Varian yang didukung:
    - 'minimal'          : Varian A Bab 3 — case folding + cleaning URL/mention/karakter khusus (tanpa normalisasi slang)
    - 'normalized' / 'A' : Varian B Bab 3 — Varian A + normalisasi slang berbasis regex batas kata & penyederhanaan huruf berulang
    - 'stopword_removed' / 'B': Varian Ablasi — Varian B + penghapusan stopword (kecuali kata negasi)
    """

    URL_PATTERN = re.compile(r"https?://\S+|www\.\S+", re.IGNORECASE)
    MENTION_PATTERN = re.compile(r"@\w+")
    ELONGATION_PATTERN = re.compile(r"([a-zA-Z])\1{2,}")
    WORD_TOKEN_PATTERN = re.compile(r"\S+")

    def __init__(self, variant: str = "A"):
        valid = ("minimal", "normalized", "stopword_removed", "A", "B")
        if variant not in valid:
            raise ValueError(f"Variant harus salah satu dari {valid}.")
        self.variant = variant

    def normalize_word(self, raw_word: str) -> str:
        # Pisahkan tanda baca di awal/akhir kata
        stripped = re.sub(r"^[^\w]+|[^\w]+$", "", raw_word, flags=re.UNICODE).lower()
        if not stripped:
            return ""
        if self.variant == "minimal":
            return stripped
        # Normalisasi huruf berulang (mis. "bangetttt" -> "banget")
        collapsed = self.ELONGATION_PATTERN.sub(r"\1", stripped)
        return SLANG_DICTIONARY.get(collapsed, collapsed)

    def extract_word_spans(self, text: str) -> List[WordSpan]:
        """Mengekstrak kata-kata asli beserta posisi karakter untuk proyeksi XAI."""
        spans: List[WordSpan] = []
        for match in self.WORD_TOKEN_PATTERN.finditer(text):
            orig = match.group(0)
            norm = self.normalize_word(orig)
            spans.append(
                WordSpan(
                    original=orig,
                    normalized=norm if norm else orig.lower(),
                    start_char=match.start(),
                    end_char=match.end(),
                )
            )
        return spans

    def preprocess(self, text: str) -> Tuple[str, List[WordSpan]]:
        """Menjalankan preprocessing dan mengembalikan (clean_text, word_spans)."""
        cleaned = self.URL_PATTERN.sub(" ", text.strip())
        cleaned = self.MENTION_PATTERN.sub(" ", cleaned)
        spans = self.extract_word_spans(cleaned)

        tokens: List[str] = []
        for sp in spans:
            w = sp.normalized
            if not w:
                continue
            if self.variant in ("B", "stopword_removed"):
                if w in INDONESIAN_STOPWORDS and w not in NEGATION_WORDS:
                    continue
            tokens.append(w)

        return " ".join(tokens), spans

