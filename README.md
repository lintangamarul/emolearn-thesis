# EmoLearn — Multitask IndoBERT-CNN + Explainable AI untuk Analisis Sentimen & Deteksi Emosi Siswa

Purwarupa tesis S2 (FTII UNISBANK Semarang, 2026):

> **Pengembangan Multitask IndoBERT-CNN Berbasis Explainable AI untuk Analisis Sentimen dan Deteksi Emosi Siswa pada Interaksi Pembelajaran Digital**

Siswa mengisi form refleksi setelah belajar digital → teks diklasifikasikan **sentimen (3 kelas)** dan **emosi belajar (6 kelas)** sekaligus → guru melihat dashboard, **penjelasan XAI per kata**, dan rekomendasi perbaikan.

- Sentimen: Positif · Netral · Negatif
- Emosi: Senang · Antusias · Netral · Bingung · Bosan · Frustrasi
- 4 dimensi interaksi: `konten_materi`, `antarmuka_ui`, `sistem_teknis`, `metode_interaksi`

Rencana lengkap: [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md) · Indeks dokumentasi: [docs/README.md](docs/README.md)
- Panduan Pengguna per Peran: [Siswa](docs/PANDUAN_PENGGUNA_SISWA.md) · [Guru](docs/PANDUAN_PENGGUNA_GURU.md) · [Admin & Peneliti](docs/PANDUAN_PENGGUNA_ADMIN.md)
- Referensi Teknis ML/AI/XAI untuk Naskah Tesis: [DOKUMENTASI_TEKNIS_ML_AI_TESIS.md](docs/DOKUMENTASI_TEKNIS_ML_AI_TESIS.md) · [Panduan Anotasi](docs/PANDUAN_ANOTASI_MULTITASK_XAI.md)

## Struktur Repositori

```
├── IMPLEMENTATION_PLAN.md        # rencana implementasi (v3.1)
├── generate_organic_dataset.py   # generator dataset sintetis v2
├── data/synthetic/{v1,v2}/       # dataset sintetis (v2 = label_sentiment + ID klausa)
├── dataset_organik/              # salinan dataset (kompatibel skema lama)
├── ml/                           # paket Python: model, XAI, evaluasi, FastAPI
├── web/                          # aplikasi Laravel (Blade + Alpine.js + Tailwind CDN)
├── docker/ + docker-compose.yml  # deployment (belum diuji end-to-end)
└── docs/                         # panduan anotasi
```

## Menjalankan (lokal)

Prasyarat: PHP 8.4+, Composer, Python 3.10+.

**1. Web (Laravel)**
```bash
cd web
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite        # jika DB_CONNECTION=sqlite
php artisan migrate:fresh --seed
php artisan serve                     # http://127.0.0.1:8000
```
Akun awal seeder (set kata sandi melalui `.env`: `SEED_ADMIN_PASSWORD`, `SEED_GURU_PASSWORD`, `SEED_MURID_PASSWORD`; default lokal: `EmoLearnAdmin#2026`, `EmoLearnGuru#2026`, `EmoLearnSiswa#2026`): `admin@emolearn.id`, `guru@emolearn.id`, `murid1@emolearn.id`. Seluruh bypass/mode demo tanpa kata sandi telah dihapus dan login dilindungi rate-limiting + RBAC.

Aplikasi memanggil FastAPI (`ML_SERVICE_URL`); jika tidak aktif, otomatis memakai jembatan CLI Python (`ml/src/emolearn_ml/cli_predict.py`), lalu fallback PHP.

**2. ML**
```bash
# dari root repo (fitur inti memakai pustaka standar Python)
PYTHONPATH=ml/src python3 ml/src/emolearn_ml/train.py
PYTHONPATH=ml/src python3 -m unittest discover -s ml/tests -v

# layanan REST (butuh: pip install -r ml/requirements.txt)
PYTHONPATH=ml/src uvicorn emolearn_ml.serve.app:app --port 8001
```

**3. Tes web**
```bash
cd web && php vendor/phpunit/phpunit/phpunit
```

## Status & Keterbatasan (harap dibaca)

- **Mesin inferensi yang berjalan saat ini** adalah `CalibratedMultitaskEngine` (bobot log-odds n-gram + leksikon domain), **bukan** IndoBERT-CNN yang sudah dilatih. Arsitektur PyTorch (`mtl_bert_cnn.py`, `losses.py`, `integrated_gradients.py`, dll.) sudah ditulis tetapi **belum dilatih/diuji** dengan bobot IndoBERT; pelatihan dijadwalkan di GPU kampus.
- Skor **Macro-F1 = 1,0** pada data sintetis adalah *sanity check*, **bukan bukti performa** (lihat temuan audit D1 di rencana). Bukti performa harus dari data siswa nyata/terelisitasi (skenario S2–S4).
- Metrik XAI pada atribusi saat ini dihitung dari mesin n-gram; metode Integrated Gradients/LIME versi PyTorch belum divalidasi.
- Angka metrik pada `DatabaseSeeder` (mis. model baseline B4) adalah **data demo/placeholder**.
- Seluruh data di repo bersifat **sintetis berbasis tata bahasa**; tidak ada data siswa nyata. Jangan commit data siswa asli.
- Docker Compose dan FastAPI belum diuji end-to-end; `pytest` belum dipakai (tes Python memakai `unittest`).
- Impor CSV Google Forms: batas 250 baris per impor sinkron; contoh CSV Google Forms nyata menyusul (pemetaan kolom dinamis).

## Lisensi

Belum ditentukan — tambahkan sebelum repositori dibuat publik.
