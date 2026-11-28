"""EmoLearn ML & XAI Package: Multitask IndoBERT-CNN with Explainable AI."""

__version__ = "1.0.0"

EMOTION_LABELS = ["Senang", "Antusias", "Netral", "Bingung", "Bosan", "Frustrasi"]
SENTIMENT_LABELS = ["Positif", "Netral", "Negatif"]
ASPECT_LABELS = ["konten_materi", "antarmuka_ui", "sistem_teknis", "metode_interaksi"]

EMOTION_TO_SENTIMENT = {
    "Senang": "Positif",
    "Antusias": "Positif",
    "Netral": "Netral",
    "Bingung": "Negatif",
    "Bosan": "Negatif",
    "Frustrasi": "Negatif",
}

