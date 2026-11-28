# Implementation Plan

**Judul Tesis:** Pengembangan Multitask IndoBERT-CNN Berbasis Explainable AI untuk Analisis Sentimen dan Deteksi Emosi Siswa pada Interaksi Pembelajaran Digital
**Judul Sebelumnya:** Analisis Sentimen dan Kondisi Emosional Siswa pada Media Pembelajaran Digital Menggunakan BERT dan CNN
**Nama Sistem (usulan):** **EmoLearn** — Platform Refleksi Interaksi Pembelajaran Digital & Dashboard Analitik Sentimen-Emosi Berbasis Explainable AI (XAI)
**Stack:** Laravel 12 (PHP 8.4, Blade + Tailwind CSS, PostgreSQL 16) untuk aplikasi web responsif + Python 3.11 (PyTorch, HuggingFace Transformers, Captum/LIME, FastAPI) untuk layanan Machine Learning & Explainable AI
**Status dokumen:** Final v3.1 — Seluruh keputusan desain Q1–Q20 telah dikonfirmasi (23 Okt 2026); siap dieksekusi ke tahap implementasi

---

## Daftar Isi

1. [Ringkasan Eksekutif & Fokus Perubahan Judul](#1-ringkasan-eksekutif--fokus-perubahan-judul)
2. [Pemahaman Outline, Dataset, dan Temuan Audit](#2-pemahaman-outline-dataset-dan-temuan-audit)
3. [Penyelarasan Definisi terhadap Judul Baru](#3-penyelarasan-definisi-terhadap-judul-baru)
4. [Analisis Bisnis](#4-analisis-bisnis)
5. [Ruang Lingkup & Kebutuhan](#5-ruang-lingkup--kebutuhan)
6. [Arsitektur Sistem](#6-arsitektur-sistem)
7. [Desain Form Refleksi Interaksi Pembelajaran Siswa](#7-desain-form-refleksi-interaksi-pembelajaran-siswa)
8. [Rancangan Machine Learning: Multitask IndoBERT-CNN & XAI](#8-rancangan-machine-learning-multitask-indobert-cnn--xai)
9. [Rancangan Aplikasi Web Laravel](#9-rancangan-aplikasi-web-laravel)
10. [Kontrak API Laravel ↔ ML & XAI Service](#10-kontrak-api-laravel--ml--xai-service)
11. [Dashboard XAI, Laporan, dan Mesin Rekomendasi Interaksi](#11-dashboard-xai-laporan-dan-mesin-rekomendasi-interaksi)
12. [Keamanan, Privasi, dan Etika](#12-keamanan-privasi-dan-etika)
13. [Strategi Pengujian](#13-strategi-pengujian)
14. [Struktur Repositori & Deployment](#14-struktur-repositori--deployment)
15. [Roadmap Implementasi per Fase](#15-roadmap-implementasi-per-fase)
16. [Matriks Keterlacakan Judul/Outline → Implementasi](#16-matriks-keterlacakan-juduloutline--implementasi)
17. [Risiko & Mitigasi](#17-risiko--mitigasi)
18. [Keputusan Terkonfirmasi & Pertanyaan Lanjutan](#18-keputusan-terkonfirmasi--pertanyaan-lanjutan)

---

## 1. Ringkasan Eksekutif & Fokus Perubahan Judul

**Tujuan sistem:** siswa mengisi *form refleksi interaksi pembelajaran digital* setelah mengikuti sesi belajar → teks refleksi diproses secara simultan oleh arsitektur **Multitask IndoBERT-CNN** untuk memprediksi **Sentimen (3 kelas: Positif, Netral, Negatif)** dan **Emosi Belajar (6 kelas: Senang, Antusias, Netral, Bingung, Bosan, Frustrasi)** beserta ekstraksi alasan prediksi berbasis **Explainable AI (XAI)** → guru dan pengembang memperoleh **visualisasi atribusi kata/frasa (XAI highlight), peta kondisi emosional per dimensi interaksi, serta rekomendasi perbaikan** yang transparan dan dapat dipertanggungjawabkan.

### 1.1 Transformasi dari Judul Lama ke Judul Baru

Perubahan judul menjadi **"Pengembangan Multitask IndoBERT-CNN Berbasis Explainable AI untuk Analisis Sentimen dan Deteksi Emosi Siswa pada Interaksi Pembelajaran Digital"** membawa tiga penguatan ilmiah (kontribusi S2) yang langsung diintegrasikan ke dalam rencana implementasi ini:

| Pilar Judul Baru | Kondisi pada Rencana Sebelumnya (v2) | Peningkatan pada Rencana Baru (v3) |
|---|---|---|
| **1. Multitask IndoBERT-CNN** | Model hanya *single-task* (6 kelas emosi); sentimen (positif/netral/negatif) hanya dipetakan secara deterministik (aturan *hard-coded*) setelah prediksi. | Arsitektur **Multi-Task Learning (MTL)** dengan *shared backbone* (IndoBERT + Multi-Kernel 1D-CNN) dan **dua kepala klasifikasi paralel (*Dual-Head*)**: **Head 1 ( Analisis Sentimen — 3 kelas)** dan **Head 2 (Deteksi Emosi — 6 kelas)** yang dilatih bersama (*joint loss* dengan *consistency regularization*), serta evaluasi komparatif **Single-Task (STL) vs Multi-Task (MTL)**. |
| **2. Berbasis Explainable AI (XAI)** | Interpretasi hanya melihat aktivasi maksimum (*argmax*) filter CNN untuk mencari n-gram pemicu; LIME hanya disebut sekilas untuk cek kualitatif. | Kerangka **Dual-Level XAI**: (a) **Intrinsic/Structural XAI** melalui *CNN N-Gram Activation Attribution* per kelas, dan (b) **Post-hoc Local XAI** menggunakan **Integrated Gradients (Captum) / LIME** untuk menghasilkan *token-level attribution scores* (visualisasi teks berwarna di dashboard guru). Dilengkapi **evaluasi kuantitatif XAI** (*Faithfulness: Comprehensiveness & Sufficiency*). |
| **3. Interaksi Pembelajaran Digital** | Terpaku pada entitas "media pembelajaran" semata, sementara dataset memiliki 4 dimensi `aspect` yang belum terbingkai secara teoretis di judul. | Membingkai evaluasi berdasarkan **4 Dimensi Interaksi Pembelajaran Digital** (selaras dengan teori interaksi Moore & kolom `aspect` dataset): (1) *Interaksi Siswa–Konten Materi* (`konten_materi`), (2) *Interaksi Siswa–Antarmuka UI* (`antarmuka_ui`), (3) *Interaksi Siswa–Sistem Teknis* (`sistem_teknis`), dan (4) *Interaksi Siswa–Metode/Aktivitas* (`metode_interaksi`), ditambah konteks media yang digunakan. |

### 1.2 Keputusan Arsitektur Utama

| # | Keputusan | Alasan |
|---|---|---|
| 1 | Laravel dan Python dipisah sebagai dua layanan, dihubungkan REST internal (FastAPI) | Ekosistem MTL (PyTorch) & XAI (Captum/LIME) ada di Python; Laravel fokus pada bisnis, auth, dan UI |
| 2 | Prediksi MTL + komputasi XAI dijalankan **asinkron** via queue Laravel | Inferensi IndoBERT + atribusi XAI (Integrated Gradients/LIME) di CPU memerlukan waktu; UI siswa tidak boleh menunggu |
| 3 | Siswa (opsional) memilih **emosi mandiri** setelah menulis teks | Menghasilkan *gold label* untuk validasi model MTL pada data nyata |
| 4 | Dimensi interaksi & media pembelajaran **dinamis** | Siswa memilih media utama (Q3) dan dimensi interaksi yang paling berpengaruh |
| 5 | **PostgreSQL 16**, **Blade + Alpine.js** (tanpa Livewire), pelatihan di **GPU kampus** | Keputusan Q5, Q6, Q9 |
| 6 | Data sintetis hanya **bootstrap**; bukti performa MTL & XAI dari data nyata/terelisitasi | Menjawab temuan audit kritis D1–D3 |

---

## 2. Pemahaman Outline, Dataset, dan Temuan Audit

### 2.1 Inti Outline & Penyesuaian Rumusan Masalah

| Elemen | Isi (Disesuaikan dengan Judul Baru) |
|---|---|
| Masalah | Evaluasi interaksi pembelajaran digital umumnya hanya kognitif/kuesioner; aspek afektif (Pekrun, *Control-Value Theory*) terabaikan, sementara model *deep learning* sering bersifat *black-box* (sulit dipercaya guru tanpa penjelasan XAI) |
| Celah riset | Penelitian IndoBERT umumnya berhenti di *single-task* sentimen polaritas dan minim transparansi prediksi; belum menggabungkan **Multitask IndoBERT-CNN** (sentimen + emosi simultan) dengan **Explainable AI (XAI)** pada konteks interaksi pembelajaran digital di Indonesia |
| **Rumusan Masalah 1** | Bagaimana merancang dan mengimplementasikan arsitektur **Multitask IndoBERT-CNN** untuk analisis sentimen (3 kelas) dan deteksi emosi siswa (6 kelas) secara simultan pada teks refleksi interaksi pembelajaran digital? |
| **Rumusan Masalah 2** | Seberapa besar peningkatan performa (*accuracy, precision, recall, F1-score*) model **Multitask IndoBERT-CNN** dibandingkan model *Single-Task* (IndoBERT tunggal, IndoBERT-CNN *single-task*) dan metode konvensional (TF-IDF + SVM/LogReg)? |
| **Rumusan Masalah 3** | Bagaimana penerapan **Explainable AI (XAI)** (melalui atribusi filter n-gram CNN, *Integrated Gradients*, dan LIME) dalam mengekstrak fitur lokal/kata pemicu serta seberapa tinggi tingkat *faithfulness* (*comprehensiveness* & *sufficiency*) penjelasannya? |
| **Rumusan Masalah 4** | Bagaimana pemetaan sentimen, emosi, dan penjelasan XAI pada dimensi interaksi pembelajaran digital dapat dimanfaatkan sebagai sistem rekomendasi perbaikan bagi guru dan pengembang? |
| Batasan | Data refleksi interaksi pembelajaran digital (Google Forms/LMS/aplikasi EmoLearn); 3 kelas sentimen + 6 kelas emosi; Multitask IndoBERT + 1D-CNN + XAI; *text-only*; evaluasi klasifikasi (k-fold CV + *gold test*) & evaluasi XAI; **prototype dashboard**, bukan sistem produksi |

### 2.2 Audit Dataset Aktif

Dataset aktif: `dataset_organik/Dataset_Refleksi_Siswa_Clean.csv` (beserta 6 file per kelas `*_Organic.csv`). Dihasilkan oleh `generate_organic_dataset.py`.

| Properti | Nilai (hasil pemeriksaan langsung) |
|---|---|
| Format | CSV koma (RFC-4180), kolom `id, text, label, source, aspect, persona, word_count, sentence_count` |
| Jumlah | **12.000 baris**, seimbang 2.000 per kelas emosi (*Senang, Antusias, Netral, Bingung, Bosan, Frustrasi*) |
| Distribusi Sentimen (Turunan Hierarkis) | **Positif** (*Senang + Antusias*): 4.000 (33,3%) · **Netral** (*Netral*): 2.000 (16,7%) · **Negatif** (*Bingung + Bosan + Frustrasi*): 6.000 (50,0%) |
| Sumber | 100% `ai_organic_reflection` (belum ada data siswa asli) |
| Dimensi Interaksi (`aspect`) | `konten_materi` 3.112 · `metode_interaksi` 2.989 · `antarmuka_ui` 2.969 · `sistem_teknis` 2.930 |
| Persona gaya | `elaborasi` 48,6% · `formal` 24,4% · `santai` 21,8% · `singkat` 5,3% |
| Panjang | 13–48 kata (rerata 32,5; median 34); 1 kalimat 27% · 2 kalimat 24% · 3 kalimat 49% |
| Duplikat | 0 duplikat teks; 0 teks yang muncul di dua label |

Komposisi generator (dari kode): **16 anchor** waktu/aktivitas × klausa pengalaman per kelas × klausa dampak × klausa tindak lanjut × 5 pola sintaksis.

| Kelas Emosi | Sentimen | Klausa pengalaman | Klausa dampak | Klausa tindak lanjut |
|---|---|---:|---:|---:|
| Senang | Positif | 16 | 7 | 4 |
| Antusias | Positif | 13 | 7 | 4 |
| Netral | Netral | 15 | 6 | 4 |
| Bingung | Negatif | 20 | 7 | 4 |
| Bosan | Negatif | 15 | 7 | 4 |
| Frustrasi | Negatif | 15 | 7 | 4 |

### 2.3 Temuan Audit (harus ditangani sebelum pelatihan model MTL & evaluasi XAI)

| ID | Tingkat | Temuan | Dampak pada Multitask & XAI | Tindakan |
|---|---|---|---|---|
| D1 | **Kritis** | **Setiap pool klausa eksklusif per kelas — irisan antar kelas = 0.** Bukti: TF-IDF + Logistic Regression pada split acak 80/20 → **macro-F1 = 1,00** | Benchmark pada data ini tidak bisa membedakan Single-Task vs Multitask (semua ≈ 1,00), dan XAI hanya akan menyorot klausa *template* penghafalan | Akurasi pada data sintetis hanya dipakai sebagai *sanity check* pipeline (S1), **bukan bukti performa**. Evaluasi utama STL vs MTL dan XAI dilakukan pada data nyata/terelisitasi (S2–S4). Tambahkan klausa *ambiguous/overlapping* lintas kelas yang memiliki sentimen sama (mis. klausa umum keluhan yang bisa masuk Bingung atau Frustrasi) agar MTL benar-benar diuji |
| D2 | Tinggi | Penamaan "organik" dan klaim ">50.000 kombinasi unik" **menyesatkan**: variasi hanyalah permutasi klausa tetap | Penguji dapat mempertanyakan validitas data | Di tesis sebut **"data sintetis berbasis tata bahasa (grammar-based)"** untuk *pre-training/bootstrap* |
| D3 | Tinggi | **Tidak ada data siswa nyata sama sekali (0%).** | Generalisasi ke bahasa siswa SMP dan manfaat nyata XAI bagi guru belum teruji | Pilot SMP (Q1), data elisitasi, anotasi 2 orang (sentimen & emosi) → *gold test set* |
| D4 | Sedang | Artefak leksikal/gaya: tindak lanjut kelas Netral tidak natural ("Demikian refleksi pembelajaran…", "Laporan pembelajaran ini disusun secara objektif"); pola formal selalu memakai "Hal tersebut …" dan sering tidak gramatikal (2.922 baris) | XAI akan mendeteksi *spurious correlation* (*shortcut feature*: kalimat penutup = Netral). Namun, ini juga bisa dijadikan **studi kasus menarik di Bab 4 untuk membuktikan XAI mampu mendeteksi bias dataset (model debugging)!** | Tulis ulang/variasikan klausa; laporkan temuan *shortcut* oleh XAI sebelum vs sesudah perbaikan dataset sebagai bukti kegunaan XAI |
| D5 | Sedang | **Bug generator:** `replace("gak","tidak")` merusak kata di dalamnya: *agak→atidak* (69), *nggak→ngtidak* (69), *pengaksesan→pentidaksesan* (72) → ±210 kemunculan kata rusak | Merusak tokenisasi WordPiece IndoBERT dan menurunkan kualitas visualisasi token XAI | Gunakan regex batas kata (`\bgak\b`), regenerasi, dan tambahkan *dataset lint* (bagian 13) |
| D6 | Sedang | Distribusi gaya tidak mewakili siswa SMP: rerata 32 kata/3 kalimat, persona "singkat" hanya 5% | Penurunan performa saat uji nyata pada refleksi pendek | Form menerima 5–60 kata; tambah data pendek/slang di pilot & elisitasi; evaluasi per panjang teks |
| D7 | Sedang | **Skrip dan struktur data perlu dirapikan:** `generate_organic_dataset.py` berada di root dan menulis ke subfolder | Risiko salah rujuk/ketidakterlacakan | Satu sumber kebenaran (`data/` terversi), catat versi dataset dan seed |
| D8 | Info | Kolom `aspect` (`konten_materi`, `antarmuka_ui`, `sistem_teknis`, `metode_interaksi`) | Sangat selaras dengan frasa judul baru **"Interaksi Pembelajaran Digital"** | Dipakai sebagai **4 Dimensi Interaksi Pembelajaran Digital** di form siswa, analitik dashboard, dan pemicu aturan rekomendasi (serta kandidat *auxiliary task* ke-3 pada eksperimen ablasi MTL) |
| D9 | Info | Data baru tidak memuat kolom mapel/topik/media | Seeder tidak dapat diambil dari dataset | Seeder mapel dan media dari kurikulum SMP & media yang umum dipakai sekolah (Q17) |

---

## 3. Penyelarasan Definisi terhadap Judul Baru

| # | Elemen Judul / Outline | Tantangan Teknis & Ilmiah | Solusi & Rancangan pada Tesis |
|---|---|---|---|
| P1 | **"Multitask IndoBERT-CNN"** | Bagaimana merancang arsitektur MTL yang menggabungkan IndoBERT dan CNN secara koheren untuk 2 tugas sekaligus? | Gunakan skema **Hard Parameter Sharing**: `IndoBERT (last_hidden_state, L×768)` → `Shared Multi-Kernel 1D-CNN (k=2,3,4)` → `Shared Feature Vector (384-d)` yang bercabang ke dua kepala klasifikasi: **Sentiment Head (3 kelas)** dan **Emotion Head (6 kelas)**, dilatih dengan *Joint Loss* ($\mathcal{L}_{\text{MTL}} = \alpha \mathcal{L}_{\text{emo}} + (1-\alpha) \mathcal{L}_{\text{sent}} + \beta \mathcal{L}_{\text{cons}}$). Bandingkan juga dengan varian *Task-Specific CNN Branches* pada studi ablasi. |
| P2 | **"Analisis Sentimen dan Deteksi Emosi"** | Apakah label sentimen dan emosi selalu selaras 100%, atau bisa terjadi inkonsistensi prediksi antar-head? | Secara taksonomi dasar: Positif = {Senang, Antusias}, Netral = {Netral}, Negatif = {Bingung, Bosan, Frustrasi}. Namun pada data nyata (dan anotasi manusia), terdapat kasus batas (mis. kalimat *mixed sentiment* atau siswa merasa *Bingung* tetapi masih bernada *Netral/Positif* terhadap gurunya). Kita menambahkan **Hierarchical Consistency Loss ($\mathcal{L}_{\text{cons}}$)** menggunakan KL-Divergence antara probabilitas sentimen yang diprediksi *Sentiment Head* dan probabilitas sentimen hasil agregasi *Emotion Head*, lalu mengukur **Sentiment-Emotion Consistency Rate (SECR)**. |
| P3 | **"Berbasis Explainable AI (XAI)"** | Jika hanya menampilkan n-gram tertinggi dari CNN, penguji dapat menilai XAI terlalu sederhana; sebaliknya jika hanya memakai LIME, kontribusi lapisan CNN menjadi tidak terlihat. | Terapkan **Hybrid / Dual-Level XAI**: <br>1. **Intrinsic XAI (Arsitektural):** *Class-Specific CNN N-Gram Attribution* (memetakan aktivasi filter Conv1D sebelum *global max-pooling* dikalikan bobot linear head ke posisi span n-gram teks asli).<br>2. **Post-hoc XAI (Model-Agnostic / Gradient-based):** **Integrated Gradients (IG)** via pustaka `Captum` dan **LIME** untuk menghasilkan bobot atribusi per token bagi kedua tugas (Sentimen & Emosi).<br>3. **Evaluasi Kuantitatif XAI:** Mengukur metrik *Faithfulness* (**Comprehensiveness** & **Sufficiency**) serta *Agreement* antar metode XAI. |
| P4 | **"Interaksi Pembelajaran Digital"** | Apa bedanya dengan "Media Pembelajaran Digital"? | *Media* adalah alatnya (mis. Quizizz, YouTube, Google Classroom), sedangkan *Interaksi Pembelajaran Digital* mencakup pengalaman holistik siswa saat berinteraksi dengan ekosistem belajar digital yang dipetakan ke **4 Dimensi Interaksi**: (1) **Konten Materi** (*Learner–Content*), (2) **Antarmuka UI** (*Learner–Interface*), (3) **Sistem Teknis** (*Learner–System*), dan (4) **Metode Interaksi** (*Learner–Activity/Instructor*). |
| P5 | Preprocessing menyertakan *stopword removal* | Pada BERT & XAI, penghapusan kata negasi ("tidak", "belum", "kurang") akan merusak konteks semantik sekaligus menghilangkan kata kunci penting pada visualisasi XAI. | Jadikan **ablation**: (a) preprocessing ringan (mempertahankan struktur kalimat & negasi untuk IndoBERT + XAI yang mudah dibaca guru) vs (b) + *stopword removal*. |
| P6 | Baseline pembanding | Harus membuktikan dua hal: keunggulan **IndoBERT-CNN** atas metode lain, dan keunggulan **Multitask (MTL)** atas **Single-Task (STL)**. | Tetapkan matriks baseline lengkap: **B1** (TF-IDF + LinearSVC), **B2** (TF-IDF + LogReg), **B3** (Single-Task IndoBERT Linear), **B4** (Single-Task IndoBERT-CNN terpisah untuk Sentimen & Emosi), dan **H1 (Usulan: Multitask IndoBERT-CNN)**. |
| P7 | Peran XAI dalam Sistem Rekomendasi | Sebelumnya rekomendasi hanya dipicu oleh persentase emosi dan aspek. | Kini rekomendasi diperkaya dengan **XAI-Grounded Evidence**: setiap kartu rekomendasi menyertakan **bukti frasa/kata pemicu XAI teratas** (mis. *"Frustrasi 28% pada dimensi Sistem Teknis — dipicu frasa XAI: 'loading muter-muter', 'force close', 'drafnya hilang'"*) sehingga guru/pengembang langsung tahu titik masalahnya. |

---

## 4. Analisis Bisnis

### 4.1 Pernyataan Masalah Bisnis

Guru dan pengembang pembelajaran digital kesulitan memahami kondisi afektif siswa (sentimen dan gradasi emosi) secara cepat, objektif, dan **dapat dijelaskan (*explainable*)**. Model AI klasifikasi biasa yang hanya mengeluarkan label (mis. *"Frustrasi 85%"*) tanpa penjelasan membuat guru ragu dan tidak tahu bagian mana dari **interaksi pembelajaran digital** (apakah materi, tampilan UI, kendala teknis, atau metode tugas) yang memicu emosi tersebut.

### 4.2 Proposisi Nilai per Pemangku Kepentingan

| Pemangku Kepentingan | Kebutuhan | Nilai yang Diberikan EmoLearn (Multitask + XAI) |
|---|---|---|
| **Siswa (SMP)** | Cara mudah & aman menyampaikan pengalaman interaksi belajar | Form singkat ramah gadget, bahasa sederhana, umpan balik suportif, riwayat pribadi |
| **Guru** | Mengetahui kondisi sentimen & emosi kelas beserta **alasan konkretnya** | Dashboard distribusi sentimen & 6 emosi, **teks refleksi dengan sorotan warna XAI (*token highlighting*)**, frasa pemicu utama per dimensi interaksi, daftar siswa perlu perhatian, dan rekomendasi tindak lanjut |
| **Admin/Sekolah** | Tata kelola, kualitas data, monitoring keandalan AI | Manajemen pengguna/kelas/media, monitoring metrik MTL & skor *faithfulness* XAI, audit log |
| **Pengembang media/platform belajar** | Prioritas perbaikan antarmuka UI & sistem teknis berbasis bukti | Peringkat media & dimensi interaksi (`antarmuka_ui`, `sistem_teknis`) berdasarkan beban sentimen/emosi negatif beserta daftar *trigger n-grams* hasil ekstraksi XAI |
| **Peneliti (Anda)** | Bukti ilmiah tesis S2 yang kuat (MTL + XAI + Prototype) | Pipeline eksperimen STL vs MTL, evaluasi kuantitatif XAI, pengumpulan data nyata terkontrol, antarmuka anotasi |

### 4.3 Proses Bisnis (To-Be)

```mermaid
flowchart LR
    A[Guru membuka Sesi Refleksi<br/>kelas + mapel + topik + opsi media] --> B[Siswa mengisi Form Refleksi Interaksi<br/>media + dimensi interaksi + teks]
    A2[Guru/Admin impor CSV Google Forms] --> C
    B --> C[Sistem menyimpan & antre ke Queue]
    C --> D[ML Service: Multitask IndoBERT-CNN<br/>Head 1: Sentimen 3 Kelas<br/>Head 2: Emosi 6 Kelas]
    D --> E[Modul XAI<br/>CNN N-Gram Attribution +<br/>Integrated Gradients / LIME]
    E --> F[Mesin Rekomendasi Berbasis XAI<br/>sentimen × emosi × dimensi interaksi × media]
    F --> G[Dashboard Guru & Visualisasi XAI Highlight]
    E --> H{Confidence rendah atau<br/>Sentimen ≠ Emosi?}
    H -- ya --> I[Antrian Anotasi & Review]
    I --> J[Dataset Gold bertambah]
    J --> K[Retraining MTL di GPU Kampus]
    K --> D
```

### 4.4 Indikator Keberhasilan (KPI)

| Kategori | KPI | Target awal (dapat disesuaikan) |
|---|---|---|
| Model (Emosi - 6 Kelas) | Macro-F1 Deteksi Emosi pada *gold test* (data nyata + terelisitasi) | ≥ 0,70 (dilaporkan dengan 95% CI bootstrap) |
| Model (Sentimen - 3 Kelas) | Macro-F1 Analisis Sentimen pada *gold test* | ≥ 0,80 (dilaporkan dengan 95% CI bootstrap) |
| Model (MTL vs STL) | Perbandingan Multitask IndoBERT-CNN (H1) vs Single-Task (B3/B4) & Konvensional (B1/B2) pada S2–S4 | Selisih positif pada Macro-F1 dan/atau **Sentiment-Emotion Consistency Rate (SECR)** ≥ 95%; uji signifikansi McNemar |
| Explainable AI (XAI) | **Faithfulness**: *Comprehensiveness* ($\uparrow$ lebih baik) & *Sufficiency* ($\downarrow$ lebih baik) pada *gold test* | *Comprehensiveness* signifikan > *random baseline*; kesesuaian frasa XAI dengan penilaian manusia (*Plausibility*) ≥ 0,70 |
| Data | *Gold test* per kelas emosi | Target ≥ 50, minimum ≥ 30 per kelas (kelas langka dilengkapi data terelisitasi) |
| Data | Cohen's $\kappa$ antar-anotator (untuk label Emosi & Sentimen) | ≥ 0,60 |
| Produk | Waktu submit → hasil MTL + XAI tampil di dashboard | p95 < 30 detik (asinkron via queue) |
| Produk | Tingkat penyelesaian form siswa | ≥ 80% dari siswa yang diundang |
| Produk | Kepuasan guru terhadap dashboard & penjelasan XAI (SUS + kuesioner XAI) | SUS ≥ 68 |
| Produk | Impor CSV berhasil tanpa galat baris | ≥ 95% baris valid pada data uji |

**Kapasitas data pilot (25–50 siswa, jumlah teks = siswa × sesi):**

| Skenario | Siswa | Sesi refleksi | Total teks | Catatan |
|---|---:|---:|---:|---|
| Minimal | 25 | 10 | 250 | Kelas langka (mis. Frustrasi) kemungkinan < 30 → dilengkapi data elisitasi |
| Sedang | 40 | 10 | 400 | |
| Maksimal | 50 | 15 | 750 | Distribusi alami tetap tidak seimbang |

---

## 5. Ruang Lingkup & Kebutuhan

### 5.1 Dalam Lingkup (In-Scope)

- Aplikasi web responsif (*mobile-first*) 3 role (**Admin, Guru, Murid**) berbahasa Indonesia.
- Form refleksi interaksi pembelajaran digital dengan pemilihan **media dinamis** dan **dimensi interaksi** (`konten_materi`, `antarmuka_ui`, `sistem_teknis`, `metode_interaksi`).
- Layanan inferensi **Multitask IndoBERT-CNN** yang memprediksi **Sentimen (3 kelas)** dan **Emosi (6 kelas)** secara simultan.
- Layanan **Explainable AI (XAI)** yang menghasilkan bobot kontribusi kata/token (*token attributions*) dan frasa pemicu (*trigger n-grams*) untuk ditampilkan secara visual (*color-coded text highlight*) di dashboard guru.
- **Impor CSV Google Forms (MVP)**.
- Dashboard analitik guru: distribusi sentimen & emosi, peta panas dimensi interaksi & media, visualisasi XAI, peringatan dini siswa, serta rekomendasi perbaikan berbasis aturan + bukti XAI.
- Modul admin: pengguna, kelas, mapel, media, manajemen versi model MTL, antrian anotasi (termasuk deteksi inkonsistensi Sentimen↔Emosi), dan ekspor dataset anonim.

### 5.2 Di Luar Lingkup (sesuai Batasan Outline)

Analisis ekspresi wajah (*computer vision*) atau sinyal fisiologis; evaluasi dampak jangka panjang pada nilai akademik siswa; sistem produksi multi-institusi berskala komersial; aplikasi mobile native; integrasi API langsung ke LMS pihak ketiga (menggunakan impor CSV).

### 5.3 Kebutuhan Fungsional

**Murid**
- FR-S1 Login, melihat sesi refleksi interaksi pembelajaran aktif untuk kelasnya.
- FR-S2 Mengisi form refleksi (bagian 7): memilih media utama (+ opsional media tambahan), dimensi interaksi utama, teks refleksi, skala paham & nyaman, serta emosi/sentimen mandiri opsional; menyimpan draf; mengirim.
- FR-S3 Melihat riwayat refleksi dan umpan balik suportif.

**Guru**
- FR-G1 Membuat/membuka/menutup sesi refleksi untuk kelas & mapel yang diampu, menyiapkan daftar opsi media.
- FR-G2 Melihat hasil analisis **Sentimen (3 kelas)** dan **Emosi (6 kelas)** per sesi, kelas, mapel, media, **dimensi interaksi**, topik, dan periode.
- FR-G3 Melihat **penjelasan XAI** pada tingkat sesi (frasa n-gram pemicu teratas per emosi/sentimen) maupun pada tingkat individu (**teks refleksi dengan sorotan warna per kata/token** yang menunjukkan alasan prediksi model).
- FR-G4 Melihat **daftar siswa (nama) yang perlu perhatian** dan membaca jawaban individual beserta penjelasan XAI-nya (tercatat di `audit_log`).
- FR-G5 Melihat rekomendasi perbaikan berbasis dimensi interaksi + bukti XAI, serta menandai "sudah ditindaklanjuti".
- FR-G6 Mengekspor laporan PDF/CSV (termasuk ringkasan XAI).
- FR-G7 Mengoreksi label prediksi Sentimen dan/atau Emosi (*human-in-the-loop*).
- FR-G8 Mengimpor CSV Google Forms untuk sesi miliknya.

**Admin**
- FR-A1 CRUD pengguna, kelas, mapel, media pembelajaran, penugasan guru.
- FR-A2 Monitoring antrian prediksi & kesehatan layanan ML + XAI.
- FR-A3 Manajemen versi model Multitask (aktifkan/rollback) dan melihat metrik evaluasi (Macro-F1 Sentimen, Macro-F1 Emosi, SECR, dan skor XAI Faithfulness).
- FR-A4 Antrian anotasi (menampilkan prediksi Sentimen, Emosi, dan sorotan XAI untuk mempercepat kerja anotator), serta ekspor dataset anonim untuk *retraining*.
- FR-A5 Konfigurasi ambang rekomendasi (default 30/30/20%).
- FR-A6 Audit log.
- FR-A7 Impor CSV Google Forms (semua sesi) dan riwayat batch impor.

### 5.4 Kebutuhan Non-Fungsional

| Aspek | Kebutuhan |
|---|---|
| Responsif | Mobile-first, nyaman di layar ≥ 360 px |
| Kinerja | Form render < 2 detik; prediksi MTL + XAI asinkron p95 < 30 detik (CPU); mode XAI cepat (*CNN Attribution + Integrated Gradients*) sebagai default dan LIME sebagai *on-demand/batch* bila diperlukan |
| Keamanan | RBAC, CSRF, rate limiting, validasi input, sanitasi HTML pada *rendering* token XAI (mencegah XSS), token layanan internal |
| Privasi | Transparansi ke siswa bahwa guru dapat melihat jawaban (tanpa form persetujuan orang tua/wali terpisah, cukup izin pihak sekolah & pemberitahuan di aplikasi — Q15), minimisasi data ke ML service, anonimisasi saat ekspor riset |
| Keandalan | Prediksi gagal otomatis di-retry; form tetap tersimpan walau ML service sedang mati |
| Hosting & Deploy | Seluruh layanan aplikasi pilot (Laravel, PostgreSQL, Redis, FastAPI ML/XAI) di-deploy pada **VPS** menggunakan Docker Compose (Q12) |

---

## 6. Arsitektur Sistem

```mermaid
flowchart TB
    subgraph Client["Browser / Gadget (Responsive)"]
        M[Murid] --- W
        G[Guru] --- W
        A[Admin] --- W
    end
    W[Laravel 12 Web App<br/>Blade + Tailwind + Alpine.js<br/>Chart.js + XAI Token Highlighter]
    W --> DB[(PostgreSQL 16)]
    W --> R[(Redis: Queue & Cache)]
    R --> Q[Laravel Queue Worker]
    Q -- "HTTP + X-Service-Token<br/>(id, text, xai_method)" --> ML
    subgraph MLS["Python ML & XAI Service (FastAPI)"]
        ML[FastAPI Router] --> PRE[Preprocessing]
        PRE --> BERT[Shared IndoBERT Encoder]
        BERT --> CNN[Shared Multi-Kernel 1D-CNN]
        CNN --> H_SENT[Head 1: Analisis Sentimen<br/>3 Kelas]
        CNN --> H_EMO[Head 2: Deteksi Emosi<br/>6 Kelas]
        H_SENT & H_EMO --> XAI[XAI Engine:<br/>1. CNN N-Gram Attribution<br/>2. Integrated Gradients / LIME]
    end
    ML --- ART[(Artefak Model MTL<br/>/models/vX)]
    subgraph GPU["Server GPU Kampus"]
        TR[MTL Training & XAI Eval Pipeline]
    end
    TR -- "rsync artefak + metrics" --> ART
    DS[(Dataset Terversi<br/>CSV/Parquet)] --> TR
```

### 6.1 Alur Sekuensial Submit Refleksi & Ekstraksi XAI

```mermaid
sequenceDiagram
    participant S as Murid
    participant L as Laravel
    participant Q as Queue
    participant M as ML & XAI Service
    participant D as DB
    S->>L: POST /refleksi (media, dimensi interaksi, teks, skala, emosi mandiri?)
    L->>D: simpan refleksi (status prediksi = pending)
    L->>Q: dispatch PredictReflectionJob
    L-->>S: 201 "Terima kasih" (tanpa menunggu)
    Q->>M: POST /v1/predict {id, text, explain: true}
    M-->>Q: sentiment (label, probs), emotion (label, probs),<br/>consistent, xai (tokens_attribution, trigger_ngrams), model_version
    Q->>D: simpan prediksi MTL + payload XAI + needs_review
    Q->>L: event → perbarui agregat dimensi interaksi & rekomendasi XAI
    Note over L: Guru melihat hasil & sorotan kata XAI di dashboard
```

---

## 7. Desain Form Refleksi Interaksi Pembelajaran Siswa

Form dirancang untuk menangkap pengalaman **interaksi pembelajaran digital** secara utuh (teks bebas untuk dianalisis model Multitask IndoBERT-CNN + metadata konteks dimensi interaksi & media).

### 7.1 Konteks Otomatis (dari Sesi Refleksi)

Kelas, mata pelajaran, topik/materi, tanggal, dan **daftar opsi media pembelajaran digital** yang disiapkan guru.

### 7.2 Isian Siswa

| # | Pertanyaan | Tipe | Dipakai Model MTL? | Tujuan |
|---|---|---|---|---|
| 1 | "Media digital apa yang paling kamu pakai pada sesi belajar ini?" | Pilih **1 media utama** (dari daftar sesi + "Lainnya") + media tambahan opsional | Tidak | Atribusi ke media pembelajaran (Q3 dinamis) |
| 2 | "Ceritakan pengalaman dan perasaanmu selama berinteraksi dengan media/materi belajar hari ini." | Teks bebas (min. 5 kata, saran 1–3 kalimat, maks. 500 karakter) | **Ya (input utama Multitask IndoBERT-CNN & XAI)** | Sumber utama analisis sentimen, deteksi emosi, dan ekstraksi penjelasan XAI |
| 3 | "Bagian interaksi mana yang paling memengaruhi pengalamanmu tadi?" | Pilih **1 Dimensi Interaksi Pembelajaran Digital**:<br>• *Isi & Penjelasan Materi* (`konten_materi`)<br>• *Tampilan & Kemudahan Menu/UI* (`antarmuka_ui`)<br>• *Kondisi Teknis Aplikasi/Jaringan* (`sistem_teknis`)<br>• *Cara Kegiatan/Tugas/Kuis/Diskusi* (`metode_interaksi`)<br>• *Tidak ada yang spesifik* (`tidak_spesifik`) | Tidak (dipakai untuk analitik & rekomendasi; kandidat *auxiliary task* saat riset) | Memetakan **Interaksi Pembelajaran Digital** sesuai judul baru & kolom `aspect` dataset |
| 4 | "Seberapa paham kamu dengan materi hari ini?" | Skala 1–5 (emoji) | Tidak | Triangulasi kognitif subjektif |
| 5 | "Seberapa nyaman kamu berinteraksi menggunakan media tadi?" | Skala 1–5 (emoji) | Tidak | Triangulasi kualitas interaksi/usability |
| 6 | "Kalau harus memilih satu, perasaanmu saat belajar tadi paling dekat dengan…" | Pilihan 6 emoji (*Senang, Antusias, Netral, Bingung, Bosan, Frustrasi*) — opsional, muncul setelah teks ditulis | **Tidak (hanya validasi)** | *Gold label* mandiri untuk evaluasi; otomatis menurunkan label sentimen mandiri |

> **Catatan Privasi & Kemudahan (Q15):** Tidak diperlukan formulir persetujuan orang tua/wali terpisah; cukup izin pelaksanaan di sekolah dan informasi singkat di layar form bahwa jawaban refleksi akan dibaca oleh guru pengampu untuk perbaikan pembelajaran.

---

## 8. Rancangan Machine Learning: Multitask IndoBERT-CNN & XAI

Bagian ini merupakan inti kontribusi ilmiah tesis sesuai judul baru.

### 8.1 Strategi Data & Skema Label Multitask (Menjawab D1–D7)

Setiap sampel refleksi memiliki dua target untuk **Multitask Learning**:
- `label_emotion` $\in \{\text{Senang, Antusias, Netral, Bingung, Bosan, Frustrasi}\}$ (6 kelas)
- `label_sentiment` $\in \{\text{Positif, Netral, Negatif}\}$ (3 kelas)

Pada dataset sintetis dan pemetaan dasar:
- $\text{Positif} \leftarrow \{\text{Senang, Antusias}\}$
- $\text{Netral} \leftarrow \{\text{Netral}\}$
- $\text{Negatif} \leftarrow \{\text{Bingung, Bosan, Frustrasi}\}$

Pada proses **anotasi data nyata/elisitasi (`gold`)**, kedua anotator memberikan label **Emosi (6 kelas)** dan **Sentimen (3 kelas)** secara eksplisit (sehingga jika ada teks nyata yang nuansa sentimen dan emosinya tidak trivial, model MTL dapat mempelajarinya).

**Langkah perbaikan generator sintetis (`generate_organic_dataset.py`) untuk mendukung evaluasi MTL & XAI:**
1. Perbaiki bug regex batas kata `\bgak\b` (D5) dan struktur kalimat `"Hal tersebut ..."` serta klausa penutup eksklusif kelas Netral (D4).
2. **Tambahkan klausa lintas-kelas (*shared/overlapping clauses* dalam satu kutub sentimen):** misalnya, beberapa klausa dampak negatif umum (*"jadi kepikiran terus pas belajar"*, *"kurang maksimal ngikutin sesi hari ini"*) dapat muncul baik di kelas `Bingung`, `Bosan`, maupun `Frustrasi`. Dengan demikian, *Sentiment Head* (3 kelas) dan *Emotion Head* (6 kelas) benar-benar saling membantu disambiguasi konteks!
3. Tambahkan kolom `label_sentiment` eksplisit ke skema dataset terproses (`data/processed/`).

### 8.2 Preprocessing (Sesuai Outline + Kebutuhan XAI)

Agar visualisasi **Explainable AI (XAI)** tetap natural saat dibaca oleh guru (tidak ada kata yang hilang secara aneh), **Varian A (ringan, tanpa stopword removal)** ditetapkan sebagai *pipeline* utama untuk IndoBERT-CNN & XAI, sedangkan **Varian B (+ stopword removal kecuali negasi)** diuji sebagai *ablation study*.

| Langkah | Varian A (Utama: MTL + XAI) | Varian B (Ablation) |
|---|---|---|
| Case folding | ✔ | ✔ |
| Cleaning (URL, mention, emoji → token teks, normalisasi huruf berulang *"bangetttt"* → *"banget"*) | ✔ | ✔ |
| Normalisasi slang berbasis kamus dengan regex `\b` (*bgt→banget, gak/ga/nggak→tidak, udah→sudah, krn→karena*, dll.) + menyimpan *offset mapping* ke teks asli | ✔ | ✔ |
| Tokenization | WordPiece IndoBERT (`return_offsets_mapping=True` untuk proyeksi XAI ke kata asli) | WordPiece IndoBERT |
| Stopword removal | ✘ (menjaga keutuhan struktur kalimat & kata negasi bagi Attention BERT dan atribusi XAI) | ✔ (kecuali kata negasi: *tidak, bukan, belum, jangan, kurang*) |

### 8.3 Arsitektur Model: Multitask IndoBERT-CNN

Arsitektur menggunakan pendekatan **Hard Parameter Sharing** pada *contextual encoder* (IndoBERT) dan *local n-gram feature extractor* (Multi-Kernel 1D-CNN), diikuti oleh **Dual Task-Specific Heads** serta mekanisme **Hierarchical Sentiment-Emotion Consistency**:

```mermaid
flowchart TB
    T["Teks Refleksi Interaksi Siswa"] --> TOK["Tokenizer IndoBERT<br/>(max_len = 96, offset_mapping)"]
    TOK --> BERT["Shared IndoBERT Encoder<br/>last_hidden_state: H ∈ ℝ^(L × 768)"]
    BERT --> DROP1["Spatial / Embedding Dropout (p=0.2)"]
    
    subgraph CNN_BLOCK["Shared Multi-Kernel 1D-CNN (Local N-Gram Extractor)"]
        DROP1 --> C2["Conv1D (k=2, filters=128) + ReLU<br/>Bigram Features"]
        DROP1 --> C3["Conv1D (k=3, filters=128) + ReLU<br/>Trigram Features"]
        DROP1 --> C4["Conv1D (k=4, filters=128) + ReLU<br/>4-gram Features"]
        C2 --> P2["Global Max-Pool + Argmax Index"]
        C3 --> P3["Global Max-Pool + Argmax Index"]
        C4 --> P4["Global Max-Pool + Argmax Index"]
        P2 & P3 & P4 --> CAT["Concatenate Shared Feature Vector<br/>z ∈ ℝ^384"]
    end

    CAT --> DROP2["Dropout (p=0.3)"]

    subgraph MTL_HEADS["Multitask Classification Heads"]
        DROP2 --> FC_SENT["Sentiment Head<br/>Linear(384→128) → ReLU → Linear(128→3)"]
        DROP2 --> FC_EMO["Emotion Head<br/>Linear(384→128) → ReLU → Linear(128→6)"]
        FC_SENT --> P_SENT["Softmax: P_sent (Positif, Netral, Negatif)"]
        FC_EMO --> P_EMO["Softmax: P_emo (6 Kelas Emosi)"]
    end

    P_SENT & P_EMO --> CONS["Consistency Regularization Loss (L_cons)<br/>KL(P_sent || M · P_emo)"]
    P2 & P3 & P4 & FC_SENT & FC_EMO --> XAI_MOD["Dual-Level XAI Module<br/>1. CNN Filter N-Gram Attribution<br/>2. Integrated Gradients / LIME"]
```

#### Rumusan Fungsi Objektif Multitask (*Joint Loss Function*)

Untuk melatih kedua kepala klasifikasi secara simultan dan menjaga agar prediksi sentimen tidak bertolak belakang dengan prediksi emosi, fungsi *loss* total didefinisikan sebagai:

$$\mathcal{L}_{\text{total}} = \lambda_{\text{emo}} \, \mathcal{L}_{\text{emo}}(\hat{y}_{\text{emo}}, y_{\text{emo}}) + \lambda_{\text{sent}} \, \mathcal{L}_{\text{sent}}(\hat{y}_{\text{sent}}, y_{\text{sent}}) + \lambda_{\text{cons}} \, \mathcal{L}_{\text{cons}}(\hat{p}_{\text{sent}}, \mathbf{M}\hat{p}_{\text{emo}})$$

Di mana:
- $\mathcal{L}_{\text{emo}}$: *Class-weighted Cross-Entropy Loss* (dengan *label smoothing* $\epsilon = 0.05$) untuk 6 kelas emosi.
- $\mathcal{L}_{\text{sent}}$: *Class-weighted Cross-Entropy Loss* untuk 3 kelas sentimen.
- $\mathbf{M} \in \{0,1\}^{3 \times 6}$: Matriks transisi hierarkis yang memetakan distribusi probabilitas 6 emosi $\hat{p}_{\text{emo}}$ ke 3 kutub sentimen ($\tilde{p}_{\text{pos}} = \hat{p}_{\text{Senang}} + \hat{p}_{\text{Antusias}}$, $\tilde{p}_{\text{net}} = \hat{p}_{\text{Netral}}$, $\tilde{p}_{\text{neg}} = \hat{p}_{\text{Bingung}} + \hat{p}_{\text{Bosan}} + \hat{p}_{\text{Frustrasi}}$).
- $\mathcal{L}_{\text{cons}} = D_{\text{KL}}(\hat{p}_{\text{sent}} \parallel \mathbf{M}\hat{p}_{\text{emo}})$: *Consistency Regularization Loss* yang mendorong kedua *head* menghasilkan prediksi yang selaras secara semantik.
- Eksperimen pembobotan: dibandingkan antara **bobot statis** ($\lambda_{\text{emo}}=0.6, \lambda_{\text{sent}}=0.3, \lambda_{\text{cons}}=0.1$) dan **Homoscedastic Uncertainty Weighting** (Kendall et al., 2018) di mana bobot antar-tugas dipelajari secara otomatis.

*(Catatan Ablasi Arsitektur MTL)*: Selain varian *Shared CNN* di atas, akan diuji pula varian **Split/Task-Specific CNN** (IndoBERT dibagi bersama, tetapi *Sentiment Head* dan *Emotion Head* masing-masing memiliki cabang Conv1D sendiri) untuk melihat arsitektur mana yang memberikan F1-score lebih tinggi pada Bab 4.

### 8.4 Desain Modul Explainable AI (XAI) — Menjawab Judul & RM 3

Agar kata **"Berbasis Explainable AI"** pada judul memiliki bobot metodologis yang kokoh, sistem mengimplementasikan **dua lapisan XAI yang saling melengkapi**:

#### 1. Intrinsic / Architecture-Specific XAI: *CNN N-Gram Activation Attribution*
Memanfaatkan struktur lapisan 1D-CNN secara langsung (sangat cepat, *zero overhead* saat inferensi):
- Untuk setiap filter $f$ pada kernel ukuran $k \in \{2, 3, 4\}$, simpan posisi indeks token $t^*_f = \arg\max_t a_{f,t}$ dan nilai aktivasi maksimumnya $m_f = \max_t a_{f,t}$ sebelum *Global Max-Pooling*.
- Hitung skor kontribusi filter $f$ terhadap kelas target $c$ (baik untuk kelas Emosi maupun Sentimen) melalui perkalian aktivasi dengan bobot efektif jaringan menuju logit kelas $c$:
  $$s_{f}^{(c)} = m_f \cdot w_{f \to c}$$
- Petakan rentang token $[t^*_f, t^*_f + k - 1]$ kembali ke kata utuh Bahasa Indonesia menggunakan `offset_mapping`, lalu ambil **Top-$K$ Trigger N-Grams** dengan skor $s_{f}^{(c)} > 0$ tertinggi sebagai frasa pemicu lokal.

#### 2. Post-Hoc Local XAI: *Integrated Gradients (Captum)* & *LIME*
Memberikan bobot atribusi pada setiap kata/token ($w_1, w_2, \dots, w_n$) dalam kalimat refleksi siswa:
- **Metode Utama (Real-time Default): Layer Integrated Gradients (IG)** (Sundararajan et al., 2017; via pustaka `captum` PyTorch) pada lapisan *word embedding* IndoBERT. Menghitung integral gradien logit prediksi Sentimen dan Emosi terhadap embedding input dari *baseline* (vektor token `[PAD]`). Hanya membutuhkan $m=20\text{--}32$ langkah interpolasi ($\approx 0,3\text{--}0,6$ detik di CPU) dan secara matematis memenuhi aksioma *Sensitivity* dan *Completeness*.
- **Metode Pembanding (Eksperimen Tesis & On-Demand): LIME (`LimeTextExplainer`)** (Ribeiro et al., 2016). Melakukan *perturbation* kata pada teks refleksi dan melatih *local surrogate linear model* untuk membandingkan konsistensi penjelasan *gradient-based* (IG) vs *perturbation-based* (LIME) vs *structural* (CNN N-Gram).
- **Agregasi Subword-ke-Kata:** Skor atribusi token WordPiece (mis. `me`, `##mbingung`, `##kan`) diagregasi ($\sum$ atau $\max$ bertanda) menjadi skor per kata utuh (`membingungkan`) dan dinormalisasi ke rentang $[-1, +1]$ agar siap divisualisasikan dengan kode warna di antarmuka guru.

#### 3. Evaluasi Kuantitatif XAI (Untuk Bab 4 Tesis)
Penjelasan XAI tidak hanya ditampilkan sebagai gambar, tetapi dievaluasi secara kuantitatif pada *Gold Test Set* menggunakan metrik standar literatur XAI (DeYoung et al., 2020 - ERASER benchmark):
1. **Comprehensiveness ($\uparrow$ lebih tinggi lebih baik):** Seberapa besar penurunan probabilitas kelas prediksi $\hat{y}$ ketika top-$k\%$ (mis. $k=10\%, 20\%, 30\%$) kata terpenting menurut XAI dihapus (*masked*) dari teks?
   $$\text{Comprehensiveness} = P(y = \hat{y} \mid x) - P(y = \hat{y} \mid x \setminus r_k)$$
2. **Sufficiency ($\downarrow$ lebih rendah lebih baik):** Seberapa dekat probabilitas kelas prediksi jika model **hanya** diberikan top-$k\%$ kata terpenting hasil ekstraksi XAI ($r_k$)?
   $$\text{Sufficiency} = P(y = \hat{y} \mid x) - P(y = \hat{y} \mid r_k)$$
3. **Rank Correlation / Agreement Antar-Metode XAI:** Mengukur korelasi Spearman/IoU Top-3 kata antara *CNN N-Gram Attribution*, *Integrated Gradients*, dan *LIME*.
4. **Human Plausibility (Token Rationale Agreement):** Pada subset sampel *gold test*, anotator juga menandai 1–2 frasa alasan emosi; dihitung *Token-level F1 / IoU* antara sorotan XAI dan sorotan manusia.

### 8.5 Model Pembanding (Baseline) & Studi Ablasi

Untuk menjawab Rumusan Masalah 2 secara meyakinkan, eksperimen membandingkan 5 konfigurasi model utama:

| ID | Kategori | Model | Tugas yang Dilatih | Tujuan Pembandingan |
|---|---|---|---|---|
| **B1** | Konvensional | TF-IDF (1–2 gram) + LinearSVC | STL Sentimen & STL Emosi (terpisah) | Baseline klasik cepat |
| **B2** | Konvensional | TF-IDF (1–2 gram) + Logistic Regression | STL Sentimen & STL Emosi (terpisah) | Baseline probabilistik klasik |
| **B3** | Deep Learning (STL) | IndoBERT Fine-tune + Linear Head (tanpa CNN) | STL Sentimen & STL Emosi (terpisah) | Menguji kontribusi penambahan lapisan 1D-CNN |
| **B4** | Deep Learning (STL Hibrida) | **Single-Task IndoBERT-CNN** (2 model terpisah) | Model A: Sentimen (3 kelas)<br>Model B: Emosi (6 kelas) | Menguji kontribusi murni **Multitask Learning (MTL)** dibandingkan *Single-Task* pada arsitektur yang sama |
| **H1** | **Model Usulan (MTL + XAI)** | **Multitask IndoBERT-CNN + Consistency Loss + XAI** | **Simultan: Sentimen (3 kelas) + Emosi (6 kelas)** | Membuktikan keunggulan performa, efisiensi (1 model untuk 2 tugas), konsistensi hierarkis (SECR), dan transparansi XAI |

**Studi Ablasi pada Bab 4:**
1. *Single-Task* (B4) vs *Multitask tanpa $\mathcal{L}_{\text{cons}}$* vs *Multitask dengan $\mathcal{L}_{\text{cons}}$* (H1) vs *Multitask 3-Head (+ Aspek Interaksi)*.
2. *Shared CNN* vs *Task-Specific CNN Branches*.
3. Preprocessing Varian A (tanpa *stopword removal*) vs Varian B (+ *stopword removal*).
4. Ukuran kernel CNN: $\{3\}$ vs $\{2,3,4\}$ vs $\{3,4,5\}$.
5. Metode XAI: *CNN N-Gram Attribution* vs *Integrated Gradients* vs *LIME* (diukur dengan *Comprehensiveness*, *Sufficiency*, dan waktu komputasi per teks).

### 8.6 Protokol Evaluasi Empat Skenario

| Skenario | Latih → Uji | Tujuan | Status sebagai bukti |
|---|---|---|---|
| **S1** | Sintetis → Sintetis (k-fold) | *Sanity check* pipeline MTL & deteksi *shortcut* menggunakan XAI | **Bukan** bukti klaim utama |
| **S2** | Sintetis → Data nyata/elisitasi (*zero-shot transfer*) | Menguji *robustness* generalisasi lintas distribusi; membandingkan ketahanan MTL IndoBERT-CNN vs TF-IDF | Bukti (Rumusan 2) |
| **S3** | Data nyata/elisitasi, Stratified Multi-label/Multitask k-fold ($k=5$) | Evaluasi performa dalam domain nyata (Sentimen & Emosi) | Bukti |
| **S4** | Sintetis (Stage 1 pre-finetune) + `train_real` (Stage 2 fine-tune) → `gold_test` | **Angka utama tesis** untuk metrik klasifikasi (Sentimen & Emosi) dan metrik kuantitatif XAI | **Bukti utama** |

Metrik yang dilaporkan:
- **Tugas Sentimen (3 kelas):** Accuracy, Macro-Precision, Macro-Recall, **Macro-F1**, Weighted-F1, Confusion Matrix $3 \times 3$.
- **Tugas Emosi (6 kelas):** Accuracy, Precision/Recall/F1 per kelas, **Macro-F1**, Weighted-F1, Confusion Matrix $6 \times 6$.
- **Metrik Multitask:** **SECR (*Sentiment-Emotion Consistency Rate*)** = persentase sampel uji di mana prediksi *Sentiment Head* konsisten dengan kutub emosi dari *Emotion Head*, ditambah efisiensi parameter & waktu inferensi (1 model MTL vs 2 model STL).
- **Metrik XAI:** *Comprehensiveness* ($\uparrow$), *Sufficiency* ($\downarrow$), *Token IoU/Plausibility* ($\uparrow$), latensi ekstraksi XAI (ms/teks).

### 8.7 Struktur Kode ML & XAI (`ml/`)

```
ml/
├── pyproject.toml / requirements.lock
├── configs/                 # yaml: mtl_bert_cnn.yaml, stl_baseline.yaml, xai.yaml
├── data/{raw,processed}/    # data siswa tidak di-commit
├── notebooks/               # EDA, eksperimen MTL vs STL, visualisasi & evaluasi XAI
├── src/emolearn_ml/
│   ├── data/                # loader multitask, lint, stratified splitting
│   ├── generator/           # generator sintetis (refactor generate_organic_dataset.py)
│   ├── preprocessing/       # normalisasi slang + word offset tracker
│   ├── models/
│   │   ├── baseline.py      # B1, B2
│   │   ├── stl_bert_cnn.py  # B3, B4 (Single-Task)
│   │   ├── mtl_bert_cnn.py  # H1 (Multitask IndoBERT-CNN + Consistency Loss)
│   │   └── losses.py        # Joint Multitask + KL Consistency Loss
│   ├── xai/
│   │   ├── cnn_attribution.py       # Intrinsic CNN filter n-gram attribution
│   │   ├── integrated_gradients.py  # Captum LayerIntegratedGradients
│   │   ├── lime_explainer.py        # LIME wrapper untuk Multitask head
│   │   ├── word_aggregator.py       # Subword WordPiece -> Word-level score [-1, 1]
│   │   └── evaluate_xai.py          # Comprehensiveness, Sufficiency, Plausibility
│   ├── train.py  evaluate.py
│   └── serve/               # FastAPI app (/v1/predict, /v1/explain), schema, loader
├── artifacts/               # mtl_model_v1/, metrics.json, xai_report.json
└── tests/
```

---

## 9. Rancangan Aplikasi Web Laravel

### 9.1 Model Data (ERD) — Diperbarui untuk Multitask & XAI

```mermaid
erDiagram
    USERS ||--o{ GURU_PENGAMPU : "guru"
    KELAS ||--o{ GURU_PENGAMPU : ""
    MATA_PELAJARAN ||--o{ GURU_PENGAMPU : ""
    KELAS ||--o{ USERS : "murid berada di"
    USERS ||--o{ SESI_REFLEKSI : "dibuat guru"
    KELAS ||--o{ SESI_REFLEKSI : ""
    MATA_PELAJARAN ||--o{ SESI_REFLEKSI : ""
    SESI_REFLEKSI ||--o{ SESI_MEDIA_OPSI : ""
    MEDIA_PEMBELAJARAN ||--o{ SESI_MEDIA_OPSI : ""
    SESI_REFLEKSI ||--o{ REFLEKSI : ""
    USERS ||--o{ REFLEKSI : "murid"
    MEDIA_PEMBELAJARAN ||--o{ REFLEKSI : "media utama"
    IMPOR_BATCH ||--o{ REFLEKSI : "asal impor"
    REFLEKSI ||--o| PREDIKSI : "hasil MTL + XAI"
    MODEL_VERSI ||--o{ PREDIKSI : ""
    REFLEKSI ||--o{ ANOTASI : "label sentimen & emosi"
    USERS ||--o{ ANOTASI : "annotator"
    SESI_REFLEKSI ||--o{ REKOMENDASI : ""
    MEDIA_PEMBELAJARAN ||--o{ REKOMENDASI : ""
```

| Tabel | Kolom Kunci (Diperbarui untuk MTL + XAI + Dimensi Interaksi) |
|---|---|
| `users` | id, name, email, password, **role** (`admin`/`guru`/`murid`), nis_nip, kelas_id (murid), is_active |
| `kelas` | id, nama, tahun_ajaran |
| `mata_pelajaran` | id, nama (seed kurikulum SMP) |
| `media_pembelajaran` | id, nama, jenis (`video`,`kuis`,`lms`,`dokumen`,`simulasi`,`diskusi`,…), is_active |
| `guru_pengampu` | guru_id, kelas_id, mapel_id |
| `sesi_refleksi` | id, guru_id, kelas_id, mapel_id, topik (nullable), judul, dibuka_pada, ditutup_pada, status |
| `sesi_media_opsi` | sesi_id, media_id |
| `refleksi` | id, sesi_id, murid_id, **media_utama_id**, media_tambahan (jsonb), teks, teks_tambahan, **dimensi_interaksi** (`konten_materi`/`antarmuka_ui`/`sistem_teknis`/`metode_interaksi`/`tidak_spesifik` — *alias kolom `aspek_mandiri`*), skala_paham, skala_nyaman, emosi_mandiri (nullable), sentimen_mandiri (nullable, diturunkan otomatis dari emosi_mandiri), consent_penelitian, sumber (`app`/`google_forms`), impor_batch_id (nullable), submitted_at |
| `prediksi` | id, refleksi_id, model_versi_id, **label_emosi** (6 kelas), **confidence_emosi**, **probabilitas_emosi** (jsonb), **label_sentimen** (3 kelas), **confidence_sentimen**, **probabilitas_sentimen** (jsonb), **is_consistent** (boolean: apakah sentimen & emosi selaras), **frasa_pemicu** (jsonb: n-gram CNN untuk emosi & sentimen), **xai_token_attributions** (jsonb: daftar kata + skor kontribusi $[-1, 1]$ hasil IG/LIME), **xai_method** (`cnn_ig`/`cnn_lime`), status (`pending`/`done`/`failed`), needs_review, predicted_at |
| `anotasi` | id, refleksi_id, annotator_id, **label_emosi**, **label_sentimen**, **frasa_rasional** (jsonb opsional untuk evaluasi XAI Plausibility), catatan |
| `model_versi` | id, nama, arsitektur (`mtl-indobert-cnn`), metrik (jsonb: F1 sentimen, F1 emosi, SECR, XAI comprehensiveness/sufficiency), artefak_path, is_active, trained_at |
| `rekomendasi` | id, sesi_id, media_id, **dimensi_interaksi**, tipe, tujuan (`guru`/`pengembang`/`admin`), severity, pesan, **bukti_xai** (jsonb: frasa pemicu & contoh kutipan), dasar (jsonb), status (`baru`/`dibaca`/`ditindaklanjuti`) |
| `impor_batch` | id, pengunggah_id, sesi_id, nama_file, hash_file, pemetaan_kolom (jsonb), status, total_baris, baris_valid, baris_galat, laporan_galat (jsonb), created_at |
| `pengaturan` | key, value (ambang rekomendasi, min. sampel, metode XAI default) |
| `audit_log` | id, user_id, aksi, target, meta (jsonb), created_at |

---

## 10. Kontrak API Laravel ↔ ML & XAI Service

Autentikasi: header `X-Service-Token` (rahasia di `.env`), jaringan internal. **Tidak ada data identitas siswa** yang dikirim ke layanan ML.

### `POST /v1/predict` (Inferensi Multitask + Ekstraksi XAI)

Request:
```json
{
  "items": [
    {
      "id": "refl_123",
      "text": "pas mau kirim jawaban mendadak aplikasinya force close dan drafnya hilang, capek hati ngerjain tugas kalau kendala teknisnya gak kunjung kelar."
    }
  ],
  "options": {
    "top_ngrams": 3,
    "xai_method": "integrated_gradients"
  }
}
```

Response:
```json
{
  "model_version": "mtl-indobert-cnn-v1.0.0",
  "results": [
    {
      "id": "refl_123",
      "sentiment": {
        "label": "Negatif",
        "confidence": 0.97,
        "probabilities": {
          "Positif": 0.01,
          "Netral": 0.02,
          "Negatif": 0.97
        }
      },
      "emotion": {
        "label": "Frustrasi",
        "confidence": 0.92,
        "probabilities": {
          "Senang": 0.01,
          "Antusias": 0.01,
          "Netral": 0.01,
          "Bingung": 0.03,
          "Bosan": 0.02,
          "Frustrasi": 0.92
        }
      },
      "consistency": {
        "is_consistent": true,
        "mapped_sentiment_from_emotion": "Negatif",
        "kl_divergence": 0.012
      },
      "xai": {
        "method": "cnn_ngram+integrated_gradients",
        "trigger_ngrams_emotion": [
          { "text": "aplikasinya force close", "n": 3, "score": 0.89 },
          { "text": "drafnya hilang", "n": 2, "score": 0.84 },
          { "text": "capek hati ngerjain", "n": 3, "score": 0.78 }
        ],
        "trigger_ngrams_sentiment": [
          { "text": "aplikasinya force close", "n": 3, "score": 0.91 },
          { "text": "kendala teknisnya gak", "n": 3, "score": 0.76 }
        ],
        "token_attributions": [
          { "word": "pas", "emotion_score": 0.02, "sentiment_score": 0.01 },
          { "word": "mau", "emotion_score": 0.03, "sentiment_score": 0.02 },
          { "word": "kirim", "emotion_score": 0.08, "sentiment_score": 0.05 },
          { "word": "jawaban", "emotion_score": 0.05, "sentiment_score": 0.04 },
          { "word": "mendadak", "emotion_score": 0.42, "sentiment_score": 0.38 },
          { "word": "aplikasinya", "emotion_score": 0.55, "sentiment_score": 0.51 },
          { "word": "force", "emotion_score": 0.94, "sentiment_score": 0.90 },
          { "word": "close", "emotion_score": 0.91, "sentiment_score": 0.88 },
          { "word": "dan", "emotion_score": 0.04, "sentiment_score": 0.03 },
          { "word": "drafnya", "emotion_score": 0.76, "sentiment_score": 0.72 },
          { "word": "hilang,", "emotion_score": 0.88, "sentiment_score": 0.85 },
          { "word": "capek", "emotion_score": 0.82, "sentiment_score": 0.79 },
          { "word": "hati", "emotion_score": 0.65, "sentiment_score": 0.60 }
        ],
        "summary_explanation": "Prediksi Emosi 'Frustrasi' (92%) dan Sentimen 'Negatif' (97%) terutama dipicu oleh ekspresi kendala teknis ('aplikasinya force close', 'drafnya hilang') serta kelelahan emosional ('capek hati ngerjain')."
      },
      "needs_review": false,
      "warnings": []
    }
  ]
}
```

### `POST /v1/explain/compare` (Endpoint Khusus Eksperimen/Inspeksi Admin & Guru)
Memungkinkan perbandingan langsung hasil atribusi **CNN N-Gram**, **Integrated Gradients**, dan **LIME** beserta skor *Comprehensiveness* & *Sufficiency* pada satu teks refleksi secara interaktif di halaman detail/admin.

| Endpoint | Fungsi |
|---|---|
| `GET /health` | Status layanan & model Multitask termuat |
| `GET /v1/model/info` | Versi, tanggal latih, metrik Sentimen, metrik Emosi, SECR, metrik XAI |
| `POST /v1/predict` | Prediksi batch Multitask (Sentimen + Emosi) + XAI default (`integrated_gradients` + `cnn_ngram`) |
| `POST /v1/explain/compare` | Komparasi mendalam 3 metode XAI (CNN Attribution vs IG vs LIME) untuk 1 teks |
| `POST /v1/reload` | Muat ulang model aktif |

**Aturan `needs_review` (Human-in-the-Loop Multitask):**
Sebuah refleksi otomatis ditandai `needs_review = true` apabila:
1. `emotion.confidence < 0.60` atau `sentiment.confidence < 0.65`, **ATAU**
2. Selisih probabilitas top-1 & top-2 emosi $< 0.15$, **ATAU**
3. **`consistency.is_consistent == false`** (kepala Sentimen dan kepala Emosi tidak sepakat, misalnya Sentimen memprediksi *Positif* tetapi Emosi memprediksi *Bingung*), **ATAU**
4. `emosi_mandiri` siswa $\neq$ prediksi model.

---

## 11. Dashboard XAI, Laporan, dan Mesin Rekomendasi Interaksi

### 11.1 Komponen Dashboard Guru (Diperkaya Multitask & XAI)

| Komponen | Visual | Jawaban Pertanyaan (Keterkaitan dengan Judul Baru) |
|---|---|---|
| **Ringkasan Multitask: Sentimen (3 Kelas) & Emosi (6 Kelas)** | Dual Donut / Stacked Bar berdampingan + indikator konsistensi | Bagaimana proporsi sentimen makro (Positif/Netral/Negatif) dan rincian 6 emosi spesifik di kelas? |
| **Tren Sentimen & Emosi Lintas Sesi** | Dual-mode Line Chart (toggle Sentimen / Emosi) | Apakah interaksi pembelajaran membaik dari minggu ke minggu? |
| **Peta Panas Dimensi Interaksi × Emosi/Sentimen** | Heatmap (`konten_materi`, `antarmuka_ui`, `sistem_teknis`, `metode_interaksi` $\times$ 6 Emosi) | Dimensi **interaksi pembelajaran digital** mana yang paling banyak memicu kebingungan, kebosanan, atau frustrasi? |
| **Peta Panas Media Pembelajaran × Emosi** | Heatmap (Media utama $\times$ 6 Emosi) | Media digital mana yang paling efektif atau bermasalah? |
| **Panel Explainable AI (XAI) Global: Peta Frasa Pemicu** | Bar chart / Tag cloud berbobot dari *CNN Trigger N-Grams* & *IG Top Words* per Emosi & Dimensi Interaksi | Kata atau frasa lokal apa yang menjadi akar penyebab emosi siswa? (**Rumusan Masalah 3**) |
| **Inspektor XAI Lokal per Refleksi Siswa (*XAI Text Highlighter*)** | Komponen interaktif Alpine.js: menampilkan kalimat siswa dengan *background highlight* bergradasi sesuai `token_attributions` (toggle pandangan: *Atribusi Emosi* vs *Atribusi Sentimen*) + ringkasan penjelasan XAI | **Mengapa** AI mengklasifikasikan siswa ini sebagai *Frustrasi* atau *Bingung*? Kata mana yang paling berpengaruh? |
| **Tabel Siswa Perlu Perhatian (dengan Bukti XAI)** | Tabel nama siswa, label Sentimen & Emosi, dimensi interaksi, dan *chip* 2 frasa pemicu XAI teratas | Siapa siswa yang harus segera dibantu dan apa masalah spesifiknya? |
| **Kartu Rekomendasi Berbasis XAI** | Kartu aksi dengan *severity*, target (`Guru` / `Pengembang` / `Admin`), saran konkret, dan **kutipan frasa XAI pemicu** | Apa perbaikan konkret yang harus dilakukan pada interaksi pembelajaran digital? (**Rumusan Masalah 4**) |
| **Badge Transparansi Model & XAI** | Info versi model MTL, Macro-F1, SECR, dan skor *XAI Faithfulness* | Seberapa andal dan terkalibrasi sistem AI saat ini? |

### 11.2 Desain Visualisasi XAI Lokal di UI (Blade + Tailwind + Alpine.js)

Ketika guru membuka detail refleksi siswa, sistem tidak hanya menampilkan teks polos, melainkan menyediakan komponen **XAI Explainer Card**:
- **Toggle Task View:** Guru dapat menekan tombol `[Lihat Alasan Deteksi Emosi: Frustrasi (92%)]` atau `[Lihat Alasan Analisis Sentimen: Negatif (97%)]`.
- **Token-Level Color Coding:** Setiap kata dibungkus elemen `<span class="px-1 rounded">` dengan intensitas warna (mis. merah/oranye untuk kontribusi ke emosi negatif, hijau/biru untuk kontribusi positif, berdasarkan nilai `emotion_score` $\in [0, 1]$) serta *tooltip* skor atribusi saat kursor diarahkan.
- **Trigger N-Gram Badges:** Menampilkan 3 frasa n-gram hasil ekstraksi filter 1D-CNN.
- **Narasi Penjelasan Otomatis (`summary_explanation`):** Kalimat ringkas berbahasa Indonesia yang merangkum hasil XAI agar mudah dipahami guru non-teknis.

### 11.3 Mesin Rekomendasi Interaksi Pembelajaran Berbasis XAI (Rumusan Masalah 4)

Landasan teori: *Control-Value Theory of Achievement Emotions* (Pekrun, 2006) dipadukan dengan **4 Dimensi Interaksi Pembelajaran Digital** dan **bukti frasa pemicu XAI**. Ambang default (Q8): **Bingung ≥ 30%, Bosan ≥ 30%, Frustrasi ≥ 20%** (aktif jika $n \ge N_{\min} = 5$).

| Kondisi Pemicu (Sentimen, Emosi, & Dimensi Interaksi) | Pengayaan Bukti XAI (`bukti_xai`) | Tipe Interaksi | Tujuan | Rekomendasi Tindak Lanjut |
|---|---|---|---|---|
| **Bingung ≥ 30%** (terutama pada `konten_materi`) | Menyertakan Top-3 frasa XAI kelas Bingung pada sesi tsb (mis. *"istilah asing"*, *"loncat-loncat"*, *"contoh soalnya beda"*) | *Learner–Content* | Guru | Tambahkan *worked example* (contoh soal bertahap), glosarium istilah pada bagian yang disorot XAI, dan sesi ulasan singkat di awal pertemuan berikutnya |
| **Bosan ≥ 30%** (terutama pada `konten_materi` atau `metode_interaksi`) | Menyertakan Top-3 frasa XAI kelas Bosan (mis. *"ceramah satu arah"*, *"penuh teks panjang"*, *"monoton"*) | *Learner–Activity / Content* | Guru | Pecah materi menjadi segmen mikro (*micro-learning*), sisipkan kuis interaktif/gamifikasi, kurangi paparan satu arah |
| **Frustrasi ≥ 20%** **DAN** dimensi `sistem_teknis` dominan (≥ 30%) | Menyertakan frasa teknis yang terdeteksi XAI (mis. *"force close"*, *"loading muter-muter"*, *"gagal upload"*) | *Learner–System* | Admin & Pengembang | Periksa kapasitas server/jaringan sekolah, perbaiki bug pada fitur yang disebut di frasa XAI, dan berikan kelonggaran batas waktu pengumpulan tugas |
| **Sentimen Negatif ≥ 40%** **DAN** dimensi `antarmuka_ui` dominan (≥ 30%) | Menyertakan frasa UI dari XAI (mis. *"ketutupan keyboard"*, *"tombol navigasi mepet"*, *"font kekecilan"*) | *Learner–Interface* | Pengembang Media | Perbaiki *responsiveness* antarmuka pada layar ponsel siswa, perbesar ukuran tombol/teks, dan sederhanakan alur navigasi menu |
| **Sentimen Negatif ≥ 40%** **DAN** dimensi `metode_interaksi` dominan (≥ 30%) | Menyertakan frasa metode dari XAI (mis. *"waktu kuis lima belas menit"*, *"pembagian tugas ambigu"*) | *Learner–Instructor / Peer* | Guru | Evaluasi alokasi waktu pengerjaan kuis, perjelas rubrik/instruksi kerja kelompok, dan buka ruang tanya-jawab |
| **Sentimen Positif (Antusias + Senang) ≥ 60%** | Menyertakan frasa XAI positif pemicu keberhasilan (mis. *"simulasi praktikumnya keren"*, *"analogi gampang dicerna"*) | Praktik Baik Interaksi | Guru | Pertahankan dan jadikan pola interaksi/media pada sesi ini sebagai *best practice* untuk topik berikutnya |
| **Satu siswa mengalami Frustrasi/Bingung ≥ 3 sesi beruntun** | Menampilkan riwayat frasa XAI siswa tersebut lintas sesi | Pendampingan Individu | Guru | Lakukan pendekatan personal (*scaffolding*) sesuai kendala spesifik yang terekam pada penjelasan XAI siswa |
| **Skala paham rendah (< 3) tetapi Sentimen/Emosi Positif** | Membandingkan teks XAI dengan skor pemahaman | Validasi Kognitif-Afektif | Guru | Waspadai *illusion of competence* (siswa senang dengan gamifikasi/media, namun konsep inti belum dikuasai); lakukan kuis diagnostik singkat |

---

## 12. Keamanan, Privasi, dan Etika

Seluruh kontrol keamanan dan privasi pada Draft v2 dipertahankan dengan penyesuaian praktis sesuai konfirmasi Q11–Q20:
- **Sanitasi Rendering XAI (Pencegahan XSS):** Saat menampilkan `token_attributions` (kata-kata dari teks siswa yang diberi warna latar belakang), seluruh teks token wajib di-*escape* (`{{ $token['word'] }}` di Blade atau `x-text` di Alpine.js, **dilarang** merender input mentah siswa dengan `{!! !!}` atau `x-html` tanpa sanitasi ketat).
- **Etika Interpretasi XAI & Multitask:** Penjelasan XAI disajikan sebagai **alat bantu transparansi algoritmik** bagi guru untuk mengevaluasi interaksi pembelajaran, bukan sebagai alat penghakiman psikologis siswa.
- **Privasi Praktis & Transparansi (Q15):** Tidak mewajibkan proses birokrasi persetujuan orang tua/wali per individu; cukup koordinasi dengan guru/sekolah, pemberitahuan transparan bahwa guru pengampu dapat membaca refleksi siswa (Q4), pencatatan akses di `audit_log`, serta penghapusan identitas pribadi (nama/NIS/email) saat dataset diekspor untuk keperluan analisis tesis.

---

## 13. Strategi Pengujian

| Level | Alat | Cakupan (Termasuk Multitask & XAI) |
|---|---|---|
| Unit (Laravel) | Pest/PHPUnit | `RecommendationEngine` (termasuk injeksi `bukti_xai`), `AggregateService` (Sentimen, Emosi, Dimensi Interaksi), Policy, parser impor CSV |
| Fitur (Laravel) | Pest + HTTP fake, PostgreSQL uji | Alur submit → job → simpan hasil Multitask + JSON XAI, deteksi `needs_review` saat `is_consistent = false`, RBAC lintas role, impor CSV end-to-end |
| Kontrak API | JSON Schema | Respons `/v1/predict` memuat objek `sentiment`, `emotion`, `consistency`, dan `xai` sesuai bagian 10 |
| Unit (Python ML & XAI) | pytest | Preprocessing + *word offset alignment*, dimensi tensor `MultitaskIndoBERTCNN` (output tuple `(logits_sent, logits_emo)`), perhitungan `ConsistencyLoss`, ekstraksi `cnn_attribution` & `integrated_gradients` (panjang token XAI = jumlah kata), serta sanitasi output |
| **Dataset lint** | pytest/skrip CI | Tidak ada kata rusak (mis. `pentidaksesan`), konsistensi label `label_emotion` ↔ `label_sentiment`, laporan irisan klausa antar kelas |
| Evaluasi Model & XAI | Skrip evaluasi | Skenario S1–S4 (B1–B4 vs H1): Macro-F1 Sentimen, Macro-F1 Emosi, SECR, McNemar test, serta metrik XAI (*Comprehensiveness* & *Sufficiency*) |
| Integrasi | Docker Compose (VPS) | Laravel ↔ FastAPI (MTL + XAI) ↔ Redis ↔ PostgreSQL end-to-end |
| UAT | Skenario per role | Mobile siswa SMP, SUS guru + pertanyaan evaluasi keterbacaan visualisasi XAI oleh guru |

**Gerbang kualitas model sebelum diaktifkan di sistem:**
1. *Dataset lint* lulus 100%.
2. Macro-F1 Emosi & Macro-F1 Sentimen pada *gold test* ≥ versi aktif sebelumnya.
3. **SECR (*Sentiment-Emotion Consistency Rate*) ≥ 90%**.
4. Skor XAI *Comprehensiveness* > baseline acak dan *smoke test* endpoint `/v1/predict` lulus.

---

## 14. Struktur Repositori & Deployment (VPS)

```
analisis-sentimen/
├── IMPLEMENTATION_PLAN.md
├── data/                           # satu sumber kebenaran, terversi
│   ├── synthetic/v1/               # Arsip dataset sintetis awal (12.000 baris)
│   ├── synthetic/v2/               # Dataset sintetis v2 (perbaikan D4-D5, label_sentiment, shared clauses)
│   └── archive/                    # file/skrip lama
├── web/                            # Laravel 12 app (Blade + Tailwind + Alpine.js + PostgreSQL)
│   ├── app/{Http,Models,Policies,Services,Jobs}
│   ├── database/{migrations,seeders}
│   ├── resources/views/{murid,guru,admin,components/xai}
│   └── tests/
├── ml/                             # Layanan Python Multitask IndoBERT-CNN & XAI (lihat 8.7)
├── docker/                         # nginx, php, python Dockerfile
├── docker-compose.yml              # Siap dijalankan di lokal maupun VPS produksi/pilot
└── docs/                           # panduan anotasi multitask, laporan eksperimen MTL & XAI
```

**Target Deployment (Q12):** Seluruh komponen aplikasi web Laravel, PostgreSQL 16, Redis Queue, dan layanan FastAPI ML/XAI di-hosting di **VPS** menggunakan `docker-compose.yml`. Pelatihan model dilakukan di server GPU kampus (atau lingkungan GPU yang tersedia, perangkat diatur otomatis `cuda` / `mps` / `cpu` — Q9, Q11), lalu bobot artefak model (`artifacts/mtl_model_vX/`) diunggah ke VPS.

---

## 15. Roadmap Implementasi per Fase

| Fase | Fokus | Deliverable | Kriteria Selesai (Exit Criteria) |
|---|---|---|---|
| **0. Fondasi & Penyelarasan Judul Baru** | Finalisasi definisi MTL + XAI + Dimensi Interaksi, struktur repo, lingkungan Python 3.11 + Docker | Dokumen rencana Final v3.1, kerangka `docker-compose` | Seluruh keputusan Q1–Q20 terkunci |
| **1. Perbaikan Data & Baseline (B1–B2)** | Perbaiki generator ke v2 (D4–D7: bug regex `gak`, variasi klausa Netral, tambah klausa lintas-kelas dalam kutub sentimen yang sama, tambah kolom `label_sentiment`), *dataset lint*, panduan anotasi Multitask (Sentimen + Emosi + rasional XAI), baseline konvensional B1–B2 | `data/synthetic/v2/`, laporan EDA, hasil B1–B2 untuk tugas Sentimen & Emosi | Lint lulus; B1–B2 berjalan untuk kedua tugas |
| **2. Eksperimen Multitask IndoBERT-CNN & XAI** | Implementasi Single-Task (B3, B4), **Multitask 2-Head (H1: Sentimen + Emosi)**, serta ablasi **3-Head (+ Dimensi Interaksi)** (Q19); implementasi modul **XAI** (*CNN N-Gram Attribution* + *Integrated Gradients* + *LIME*, Q20) dan skrip evaluasi XAI (*Comprehensiveness* & *Sufficiency*) | Artefak model MTL v1 (bootstrap), hasil perbandingan STL vs MTL (2-Head & 3-Head), laporan evaluasi XAI tahap 1 | Pipeline pelatihan MTL & evaluasi XAI berjalan penuh; metrik S1–S2 lengkap |
| **3. ML & XAI Service (FastAPI)** | Endpoint `/v1/predict` (output Sentimen + Emosi + Konsistensi + Token Attributions XAI via CNN + IG) dan `/v1/explain/compare` (+ LIME) + unit test | Image Docker `ml` | Kontrak API bagian 10 lulus tes; waktu inferensi + IG terukur |
| **4. Web Inti Laravel** | Auth, 3 role, master data, seeder basic (mapel SMP & media pembelajaran dasar — Q17), migrasi database baru (mendukung kolom MTL, XAI, dan `dimensi_interaksi`) | Login & CRUD admin berfungsi | RBAC lulus uji otorisasi |
| **5. Form Refleksi Interaksi, Integrasi Queue & Impor CSV** | Sesi refleksi dengan opsi media, form murid (stepper, media dinamis Q13, 4 dimensi interaksi), `PredictReflectionJob`, **impor CSV Google Forms dengan pemetaan kolom fleksibel (Q10, Q14)** | Alur end-to-end submit/impor → prediksi MTL + XAI tersimpan di PostgreSQL | Submit tidak memblokir UI; impor CSV lulus uji |
| **6. Dashboard XAI & Mesin Rekomendasi Interaksi** | Visualisasi distribusi Sentimen & Emosi, heatmap Dimensi Interaksi & Media, komponen **XAI Token Highlighter** (Alpine.js), panel frasa pemicu XAI, mesin rekomendasi dengan `bukti_xai`, ekspor PDF/CSV | Dashboard guru lengkap berbasis XAI | Seluruh komponen bagian 11 tampil interaktif & aman dari XSS |
| **7. Admin, Anotasi Multitask & Deployment VPS** | Monitoring ML/XAI, manajemen versi model MTL, antrian anotasi (termasuk filter khusus kasus `is_consistent = false`), ekspor dataset anonim, deployment ke **VPS** (Q12) | Aplikasi aktif di VPS & loop *human-in-the-loop* berjalan | Satu siklus retraining → model MTL v1.1 diaktifkan via gerbang kualitas |
| **8. Pilot SMP, Evaluasi S3–S4 & Penulisan Tesis** | Pilot SMP (25–50 siswa) + data elisitasi (Q18), anotasi 2 orang, evaluasi lengkap **STL vs MTL** dan **XAI Faithfulness** pada *gold test set*, kuesioner SUS + XAI ke guru | *Gold test set*, tabel hasil Bab 4 (klasifikasi MTL + evaluasi XAI + rekomendasi), naskah tesis | Seluruh KPI bagian 4.4 terukur lengkap dengan 95% CI |

---

## 16. Matriks Keterlacakan Judul/Outline → Implementasi

| Kata Kunci Judul Baru / Rumusan Masalah | Implementasi Teknis di Sistem & Riset | Bagian |
|---|---|---|
| **"Pengembangan Multitask IndoBERT-CNN"** (RM 1) | `mtl_bert_cnn.py`: *Shared IndoBERT* (`last_hidden_state`) + *Shared Multi-Kernel Conv1D* ($k=2,3,4$) + *Dual Classification Heads* (Sentimen 3 kelas & Emosi 6 kelas) + *Consistency Loss* ($\mathcal{L}_{\text{cons}}$), plus studi ablasi 3-Head (+ Dimensi Interaksi) | 3-P1, 8.3, Q19 |
| **"Berbasis Explainable AI"** (RM 3) | Dual-Level XAI: (1) *Intrinsic CNN N-Gram Activation Attribution*, (2) *Post-hoc Layer Integrated Gradients (Captum)* untuk *real-time dashboard* & *LIME* untuk pembanding eksperimen Bab 4, dievaluasi dengan *Comprehensiveness*, *Sufficiency*, dan *Plausibility*, serta divisualisasikan melalui **XAI Token Highlighter** | 3-P3, 8.4, 10, 11.1, 11.2, Q20 |
| **"Analisis Sentimen dan Deteksi Emosi Siswa"** (RM 1 & RM 2) | Prediksi simultan 3 kelas Sentimen (*Positif, Netral, Negatif*) dan 6 kelas Emosi (*Senang, Antusias, Netral, Bingung, Bosan, Frustrasi*); perbandingan **Multitask (H1)** vs **Single-Task (B3, B4)** & **Konvensional (B1, B2)** menggunakan Macro-F1, SECR, dan uji McNemar | 8.1, 8.4, 8.5, 8.6 |
| **"Interaksi Pembelajaran Digital"** (RM 4) | Pemetaan refleksi ke **4 Dimensi Interaksi Pembelajaran Digital** (`konten_materi`, `antarmuka_ui`, `sistem_teknis`, `metode_interaksi`) $\times$ Media Pembelajaran Digital + **Mesin Rekomendasi Berbasis XAI** | 3-P4, 7.2, 11.1, 11.3 |
| Sumber data Google Forms / LMS (Batasan 1) | Form refleksi in-app + **fitur Impor CSV Google Forms dengan pemetaan kolom dinamis (MVP)** | 7, 9.5, Q10, Q14 |

---

## 17. Risiko & Mitigasi (Diperbarui dengan Risiko MTL & XAI)

| ID | Risiko | Dampak | Mitigasi |
|---|---|---|---|
| R1 | Dataset sintetis terlalu mudah (irisan klausa antar kelas = 0) → STL dan MTL sama-sama mendapat F1 = 1,00 | Keunggulan Multitask atas Single-Task tidak terlihat pada data sintetis | Gunakan S1 hanya untuk *sanity check*; tambahkan klausa lintas-kelas pada generator v2 (Q16); buktikan keunggulan MTL vs STL pada skenario transfer (S2) dan data nyata/elisitasi (S3–S4) |
| R2 | Data nyata sedikit (SMP 25–50 siswa) dan kelas emosi negatif langka | *Gold test* kecil, CI lebar | Kombinasikan dengan data elisitasi terarah per emosi & dimensi interaksi (Q18), gunakan *class-weighted loss*, laporkan 95% CI bootstrap |
| R3 | **Inkonsistensi prediksi antar-head pada Multitask** (mis. *Sentiment Head* = Positif, tetapi *Emotion Head* = Bingung) | Membingungkan guru di dashboard | Tambahkan *Hierarchical Consistency Loss* ($\mathcal{L}_{\text{cons}}$) saat pelatihan, ukur metrik SECR, dan otomatis masukkan prediksi yang tidak konsisten (`is_consistent = false`) ke antrian review/anotasi |
| R4 | **Komputasi XAI (khususnya LIME) lambat di CPU VPS** (bisa memakan 3–5 detik per teks karena ribuan *forward pass*) | Antrian queue menumpuk saat 1 kelas submit bersamaan di VPS | Gunakan **CNN N-Gram Attribution + Layer Integrated Gradients (`m=24` steps)** sebagai metode XAI default di produksi VPS (< 0,5 detik), sedangkan **LIME** dijalankan secara *on-demand* (saat diklik di inspektor) dan pada skrip evaluasi offline Bab 4 (Q20) |
| R5 | **XAI menyorot kata hubung/artefak template** alih-alih kata emosi yang bermakna | Kualitas penjelasan XAI rendah di mata guru/penguji | Bersihkan artefak generator (D4–D5), gunakan proyeksi subword-ke-kata utuh, filter token spesial (`[CLS]`, `[SEP]`, tanda baca murni), dan validasi dengan metrik *Comprehensiveness* & *Sufficiency* |
| R6 | Kerentanan XSS saat merender teks siswa yang diberi warna XAI di dashboard | Risiko keamanan aplikasi web | Jangan merender HTML mentah dari ML service; kirim array JSON `{word, score}` dan render menggunakan template Blade ter-*escape* / Alpine `x-for` + `x-text` |
| R7 | Izin sekolah masih diurus (Q2) | Pilot tertunda | Bangun dan uji seluruh pipeline MTL + XAI dengan data sintetis v2 terlebih dahulu; pengumpulan data siswa dimulai setelah izin sekolah siap |
| R8 | Python lokal 3.9.6 tidak kompatibel pustaka terbaru | Hambatan setup | Gunakan Python 3.11 via pyenv/uv/conda/Docker |
| R9 | Struktur CSV Google Forms belum tersedia saat ini (Q14) | Format kolom bisa beragam saat digunakan guru | Bangun fitur *Dynamic Column Mapper* pada modul impor CSV sehingga guru/admin dapat memetakan nama kolom apa pun ke field sistem |

---

## 18. Keputusan Terkonfirmasi (Q1–Q20 — Final)

Seluruh pertanyaan perancangan telah dikonfirmasi dan dikunci sebagai dasar implementasi:

| # | Aspek | Keputusan Final | Implikasi pada Implementasi |
|---|---|---|---|
| Q1 | Jenjang & jumlah responden pilot | **SMP, 25–50 siswa** | *Gold test* dilengkapi elisitasi, bahasa form ramah SMP |
| Q2 | Izin sekolah | **Sedang diurus** | Pengembangan awal memakai data sintetis v2 |
| Q3 | Pemilihan media pembelajaran | **Dinamis** + **4 Dimensi Interaksi Pembelajaran Digital** | Mendukung penuh frasa judul *"Interaksi Pembelajaran Digital"* |
| Q4 | Guru boleh melihat teks & nama siswa? | **Ya** | Nama, teks, dan **sorotan kata XAI** tampil untuk guru pada sesinya; tercatat di `audit_log` |
| Q5 | Database | **PostgreSQL 16** | Kolom `jsonb` menyimpan probabilitas MTL, `frasa_pemicu`, dan `xai_token_attributions` |
| Q6 | UI | **Blade + Tailwind + Alpine.js** | Komponen **XAI Token Highlighter** interaktif dibangun dengan Alpine.js ringan |
| Q7 | Dataset awal | **Dataset saat ini (diperbaiki ke v2)** | Arsip v1 disimpan; v2 digunakan untuk bootstrap pelatihan MTL & XAI |
| Q8 | Ambang rekomendasi | **Setuju** 30/30/20% | Diperkuat dengan penyertaan **`bukti_xai`** (frasa pemicu) pada tiap kartu rekomendasi |
| Q9 | Tempat pelatihan model | **GPU kampus (server)** | Skrip training mendeteksi otomatis `cuda` / `mps` / `cpu` |
| Q10 | Impor Google Forms CSV di MVP | **Ya, wajib** | Setiap baris impor otomatis melewati pipeline prediksi Multitask + ekstraksi XAI |
| Q11 | Spesifikasi GPU kampus | **Fleksibel / agnostik (`-`)** | Konfigurasi `batch_size`, *mixed precision* (`fp16`), dan cache model dibuat adaptif melalui file YAML/env |
| Q12 | Tempat hosting aplikasi pilot & ML service | **VPS** | `docker-compose.yml` mengemas Laravel, PostgreSQL, Redis, dan FastAPI ML/XAI dalam 1 VPS |
| Q13 | Interpretasi "dinamis" untuk media | **Siswa memilih 1 media utama dari daftar opsi guru (+ "Lainnya" dan media tambahan opsional)** | Tabel `sesi_media_opsi` + `refleksi.media_utama_id` + `refleksi.media_tambahan` |
| Q14 | Contoh CSV ekspor Google Forms | **Menyusul** | Fitur impor CSV dilengkapi *Dynamic Column Mapping UI* agar fleksibel terhadap struktur kolom apa pun |
| Q15 | Persetujuan orang tua/wali | **Tidak perlu (disederhanakan)** | Cukup izin sekolah dan pemberitahuan transparansi di form siswa tanpa birokrasi form orang tua terpisah |
| Q16 | Perbaikan dataset sintetis ke v2 | **Setuju** | Memperbaiki bug regex `gak→tidak`, kalimat formal, menambahkan kolom `label_sentiment`, dan klausa lintas-kelas untuk menguji Multitask vs Single-Task |
| Q17 | Daftar mapel SMP & media seeder awal | **Basic saja** | Mapel: *Matematika, IPA, IPS, Bahasa Indonesia, Bahasa Inggris, Informatika*. Media: *Google Classroom, Quizizz, YouTube, PowerPoint/Slide, LKPD Digital, Lainnya* |
| Q18 | Strategi data elisitasi pelengkap kelas langka | **Ya (Setuju)** | Digunakan untuk memastikan setiap kelas emosi (terutama Bingung, Bosan, Frustrasi) memiliki minimal $\ge 30$ sampel pada *gold test* |
| Q19 | Cakupan kepala klasifikasi **Multitask IndoBERT-CNN** | **Setuju: 2 Head utama (Sentimen 3 kelas + Emosi 6 kelas) + 3 Head (+ Dimensi Interaksi 4 kelas) sebagai studi ablasi di Bab 4** | Selaras 100% dengan judul tesis sekaligus memberi kedalaman eksperimen di Bab 4 |
| Q20 | Metode **Explainable AI (XAI)** | **Setuju: Kombinasi CNN N-Gram Attribution + Layer Integrated Gradients (Captum) untuk *real-time* di dashboard, serta LIME sebagai pembanding di Bab 4** | Memberikan kecepatan tinggi di VPS sekaligus kontribusi evaluasi XAI yang komprehensif untuk tesis S2 |

---

### Langkah Eksekusi Selanjutnya (Siap Dimulai)

1. **Fase 1 (Data & Baseline):** Refactor `generate_organic_dataset.py` untuk menghasilkan dataset sintetis v2 (`data/synthetic/v2/` — perbaikan bug `gak→tidak`, penambahan `label_sentiment`, perbaikan klausa Netral/formal, dan penambahan klausa lintas-kelas), membuat *dataset lint* (`pytest`), serta menjalankan baseline **B1 (TF-IDF + LinearSVC)** & **B2 (TF-IDF + LogReg)** untuk tugas Sentimen dan Emosi.
2. **Fase 2 & 3 (Multitask IndoBERT-CNN + XAI + FastAPI):** Membangun paket `ml/` (arsitektur `MultitaskIndoBERTCNN`, `ConsistencyLoss`, modul XAI `cnn_attribution`, `integrated_gradients`, `lime_explainer`, evaluasi *Comprehensiveness & Sufficiency*, serta endpoint FastAPI `/v1/predict`).
3. **Fase 4–6 (Aplikasi Web Laravel 12):** Inisialisasi proyek Laravel di `web/`, migrasi database PostgreSQL, seeder basic SMP, form refleksi interaksi siswa, modul impor CSV fleksibel, dan Dashboard Guru berbasis XAI.
