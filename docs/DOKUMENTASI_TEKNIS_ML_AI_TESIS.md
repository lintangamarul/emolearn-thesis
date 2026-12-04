# Dokumentasi Teknis Machine Learning, AI, Algoritma & Sistem untuk Penulisan Naskah Tesis

**Judul Tesis:** *Pengembangan Multitask IndoBERT-CNN Berbasis Explainable AI untuk Analisis Sentimen dan Deteksi Emosi Siswa pada Interaksi Pembelajaran Digital*  
**Institusi:** Fakultas Teknologi Informasi dan Industri (FTII), Universitas Stikubank (UNISBANK) Semarang (2026)  
**Purwarupa Sistem:** **EmoLearn** (Laravel 12 + PostgreSQL 16 + FastAPI + PyTorch/Transformers/Captum/LIME)

> **Catatan Penggunaan untuk Asisten AI Penulisan Tesis:**  
> Dokumen ini merupakan *single source of truth* teknis yang diekstrak langsung dari *codebase* proyek, dataset sintetis v2 (`12.000` baris), dataset kuesioner nyata siswa SMP Semarang (`1.841` baris), serta draf naskah `Tesis_Bab_1-3_Analisis_Sentimen_revisi_referensi (2).docx`.  
> **ATURAN KETAT KEJUJURAN ILMIAH:** Dilarang keras mengarang angka hasil eksperimen GPU untuk Bab IV. Gunakan hanya angka yang secara eksplisit berstatus **Terukur** pada dokumen ini, dan beri penanda `[MENUNGGU HASIL EKSPERIMEN GPU KAMPUS]` pada slot hasil Skenario S2–S4 PyTorch IndoBERT-CNN yang belum dijalankan pada bobot pralatih `indobenchmark/indobert-base-p1`.

---

## 1. Penyelarasan Draf Bab I–III dengan Kondisi Nyata Data & Codebase

Berdasarkan audit langsung terhadap draf `Tesis_Bab_1-3_Analisis_Sentimen_revisi_referensi (2).docx` dan berkas kuesioner nyata `draft/Kuesioner Refleksi Penggunaan Media Digital (Jawaban).xlsx`, terdapat beberapa **temuan penyelarasan penting** yang wajib diperbarui pada naskah Bab III sebelum masuk Bab IV:

| Bagian Naskah Bab III | Isi Draf Lama (Bab III) | Kondisi Nyata di Data & Sistem Saat Ini | Rekomendasi Penyesuaian Naskah |
|---|---|---|---|
| **3.2 Populasi & Sampel** | Menyebut 1 SMP mitra `[NAMA SEKOLAH]`, sampel 25–50 siswa, target 250–750 teks | Telah terkumpul **1.841 respons nyata siswa SMP** lintas beberapa sekolah di Semarang (*SMPN 1, SMPN 10, SMPN 19, SMPN 29, SMPN 31, SMPN 39, SMPN 43 Semarang, SMP PL Domenico Savio*, dll.) dari kelas 7, 8, dan 9 | Perbarui Subbab 3.2 & Tabel 3.2 agar mencerminkan sampel multi-sekolah SMP di Kota Semarang (`N = 1.841` respons Google Forms), sehingga kekuatan statistik (*statistical power*) jauh melampaui skenario minimum! |
| **3.1.1 & 3.3 Media Digital** | Contoh media: Google Classroom, Quizizz, YouTube, LKPD | Media dominan nyata di kuesioner: **Quizizz (167+)**, **Word (121+)**, **Canva (97+)**, **Pijar (89+)**, **MPI (83+)**, **Scratch (65+)**, **LKPD (34+)**, **Excel (28+)** | Perbarui daftar media pada Bab I, II, dan III agar sinkron dengan media yang benar-benar digunakan siswa SMP di lapangan. |
| **3.4 Struktur Label Emosi Kuesioner Nyata** | Diasumsikan *single-label* langsung dari form | Dari 1.841 baris kuesioner nyata, **818 baris (44,4%) bersifat multi-pilihan** (mis. `Senang/suka, Antusias/Bersemangat, Frustasi`) dan kelas sangat tidak seimbang: `Senang/suka` (1.233), `Antusias/Bersemangat` (833), `Netral` (629), `Bingung` (128), `Bosan` (37), `Frustasi/Sedih` + `Frustasi` (20) | Jelaskan secara transparan pada Subbab 3.4 bahwa: (1) kolom emosi kuesioner siswa hanya berperan sebagai *self-reported auxiliary signal*, (2) pelabelan *gold standard* tetap dilakukan oleh 2 anotator independen (*single dominant emotion* + *sentiment*, uji Cohen's $\kappa \ge 0,60$), dan (3) ketimpangan kelas ekstrem (`Frustrasi` = 20, `Bosan` = 37) ditangani dengan **data terelisitasi** + **Class-Weighted Cross-Entropy Loss** (Persamaan III.6). |
| **3.5 Praproses Data (Tabel 3.5)** | Varian A (minimal), Varian B (normalisasi), Ablasi (+ stopword removal) | Sudah diimplementasikan persis pada `ml/src/emolearn_ml/preprocessing/normalizer.py` (`variant="minimal"`, `"normalized"`, `"stopword_removed"`) dengan regex batas kata `\b` | Sudah 100% sinkron antara kode dan naskah. |
| **3.11.3 Aturan Rekomendasi (Tabel 3.9)** | 7 aturan rekomendasi dengan $N_{\min} = 5$ termasuk *Pemahaman < 3 dengan sentimen positif* | Sudah diimplementasikan lengkap di `web/app/Services/RecommendationEngine.php` dengan default $N_{\min} = 5$ | Sudah 100% sinkron antara kode dan naskah. |

---

## 2. Dataset & Audit Kualitas Data

### 2.1 Dataset Sintetis Berbasis Tata Bahasa (`v2`) — *Bootstrap & Sanity Check*
- **Lokasi File:** `data/synthetic/v2/Dataset_Refleksi_Siswa_v2.csv` (dihasilkan oleh `generate_organic_dataset.py` / `ml/src/emolearn_ml/generator/synthetic_generator.py`).
- **Jumlah Baris:** `12.000` baris seimbang sempurna (`2.000` per kelas emosi).
- **Distribusi Sentimen Hierarkis:**
  - `Positif` (*Senang + Antusias*): `4.000` (33,3%)
  - `Netral` (*Netral*): `2.000` (16,7%)
  - `Negatif` (*Bingung + Bosan + Frustrasi*): `6.000` (50,0%)
- **Distribusi 4 Dimensi Interaksi (`aspect`):** `konten_materi`, `antarmuka_ui`, `sistem_teknis`, `metode_interaksi`.
- **Perbaikan Audit v1 → v2 (D1–D7):**
  1. **D5 (Bug Regex):** Mengganti `str.replace("gak", "tidak")` menjadi regex *word boundary* (`\bgak\b`, `\bnggak\b`, `\bga\b`) sehingga **0 kata rusak** (pada v1 ditemukan ±210 kata rusak seperti *atidak*, *ngtidak*, *pentidaksesan*).
  2. **D4 (Artefak Gaya):** Menghapus kalimat penutup artifisial kelas Netral (*"Demikian refleksi pembelajaran..."*) dan pola tak gramatikal `"Hal tersebut rasanya..."`.
  3. **D1 (Klausa Lintas-Kelas):** Menambahkan `SHARED_IMPACTS_BY_SENTIMENT` (peluang 18%, `6` klausa dampak bersama lintas kelas dalam kutub sentimen yang sama) serta kolom metadata audit `anchor_id`, `experience_id`, `impact_id`, `followup_id`, `pattern`, dan kolom eksplisit `label_sentiment`.
  4. **Verifikasi Otomatis (`ml/src/emolearn_ml/data/lint.py`):** Lulus 100% (`corrupted_word_hits = 0`, `cross_label_conflicts = 0`, `inconsistent_sentiment_labels = 0`, `shared_impact_clause_count = 6`).

### 2.2 Dataset Kuesioner Nyata Siswa SMP Semarang (`draft/Kuesioner Refleksi Penggunaan Media Digital (Jawaban).xlsx`)
- **Total Responden Valid (Teks Non-Kosong):** **1.841 baris** refleksi asli siswa SMP kelas 7, 8, dan 9.
- **Panjang Teks:** Minimum `1` kata, maksimum `672` kata, rerata **`22,2` kata** (mengonfirmasi temuan audit D6 bahwa bahasa refleksi siswa SMP nyata lebih ringkas dan informal dibanding data sintetis yang rata-rata 32,5 kata).
- **Struktur Kolom Google Forms:**
  1. `Timestamp`
  2. `Nama Lengkap` *(wajib dipseudonimisasi saat masuk pipeline ML!)*
  3. `Kelas` (`8D`, `9B`, `9A`, `8A`, `8B`, `9C`, `9E`, `7B`, dll.)
  4. `Jenis Interaksi Media Pembelajaran` (`Quizizz`, `Word`, `MPI`, `Canva`, `Scratch`, `Pijar`, `LKPD`, `Excel`, dll.)
  5. `Bagaimana perasaanmu saat menggunakan media pembelajaran digital tersebut` (multi-pilihan: `Senang/suka`, `Antusias/Bersemangat`, `Netral`, `Bingung`, `Bosan`, `Frustasi/Sedih`, `Frustasi`)
  6. `Ceritakan cara rinci pengalamanmu: ...` (teks bebas utama untuk klasifikasi)
  7. `Nam Sekolah` (SMPN 1, 10, 19, 29, 31, 39, 43 Semarang, SMP PL Domenico Savio, dll.)
- **Protokol Pembagian Data Nyata (Anti Data Leakage):**
  - Sesuai Bab III Subbab 3.4, pemisahan `train_real`, `dev`, dan `gold_test` dilakukan secara **grouped by student** (atau sekolah/identitas) agar teks dari siswa yang sama tidak muncul di data latih sekaligus data uji.

---

## 3. Pipeline Praproses Teks (`ml/src/emolearn_ml/preprocessing/normalizer.py`)

Kelas `TextNormalizer` mendukung 3 konfigurasi praproses sesuai **Tabel 3.5 Bab III** sekaligus menyimpan `WordSpan(original, normalized, start_char, end_char)` untuk pemetaan balik skor XAI ke kata asli:

1. **Varian A (`minimal`):** *Case folding* + penghapusan URL (`https?://...`), *mention* (`@\w+`), dan tanda baca tepi. Mempertahankan sinyal bahasa informal asli siswa (Salsabila dkk., 2025).
2. **Varian B (`normalized` / alias `A`):** Varian A + penyederhanaan huruf berulang (`([a-zA-Z])\1{2,}` → `\1`, mis. `"bangetttt"` → `"banget"`) + normalisasi slang berbasis kamus `SLANG_DICTIONARY` (34 entri seperti `gak/ga/nggak→tidak`, `bgt→banget`, `udah→sudah`, `blm→belum`, `gabut/bosen→bosan`, `kesel→kesal`, `nyerah→menyerah`, `eror→error`, `lemot→lambat`) dengan pemisahan token batas kata.
3. **Varian Ablasi (`stopword_removed` / alias `B`):** Varian B + penghapusan kata henti `INDONESIAN_STOPWORDS` **dengan mengecualikan** himpunan kata negasi `NEGATION_WORDS = {"tidak", "bukan", "belum", "jangan", "kurang", "tanpa", "anti"}`. Digunakan untuk menguji dampak *stopword removal* terhadap model TF-IDF vs Transformer (Khairani dkk., 2024).
4. **Tokenisasi WordPiece IndoBERT:** Panjang maksimum $L = 96$ token dengan `return_offsets_mapping=True` agar agregasi subword WordPiece ke kata utuh dapat dilakukan secara presisi untuk visualisasi XAI.

---

## 4. Arsitektur Model: Multitask IndoBERT-CNN (`ml/src/emolearn_ml/models/mtl_bert_cnn.py`)

### 4.1 Alur Dimensi Tensor (*Layer-by-Layer Specification*)

Model usulan **H1 (`MultitaskIndoBERTCNN`)** menerapkan skema **Hard Parameter Sharing** pada *contextual encoder* dan ekstraktor fitur lokal:

1. **Input Tokenization:** Sekuens token IDs $\mathbf{x} \in \mathbb{Z}^{B \times L}$ ($L = 96$) dan *attention mask* $\mathbf{a} \in \{0,1\}^{B \times L}$.
2. **Shared IndoBERT Contextual Encoder (`indobenchmark/indobert-base-p1`):**
   - 12 lapisan Transformer Encoder, 12 *attention heads*, *hidden size* $D = 768$, kosakata WordPiece `30.522` token.
   - Menggunakan mekanisme *Scaled Dot-Product Multi-Head Self-Attention* (Persamaan II.1):
     $$\text{Attention}(Q, K, V) = \text{softmax}\!\left(\frac{QK^\top}{\sqrt{d_k}}\right)V$$
   - Mengambil seluruh urutan representasi token lapisan terakhir (`last_hidden_state`):
     $$\mathbf{H} \in \mathbb{R}^{B \times L \times 768}$$
   - Diikuti *Embedding Dropout* ($p = 0,2$).
3. **Shared Multi-Kernel 1D-CNN (`MultiKernelConv1DBlock`):**
   - Matriks $\mathbf{H}$ ditranspos menjadi $\mathbf{H}^\top \in \mathbb{R}^{B \times 768 \times L}$.
   - Diproses paralel oleh 3 cabang konvolusi 1D dengan ukuran kernel $k \in \{2, 3, 4\}$ (bigram, trigram, four-gram), masing-masing $F = 128$ filter:
     $$c_{f,t}^{(k)} = \text{ReLU}\!\left(\mathbf{W}_f^{(k)} \cdot \mathbf{h}_{t:t+k-1} + b_f^{(k)}\right), \quad t = 1, \dots, L - k + 1$$
   - **Global Max-Pooling over Time** (sekaligus menyimpan indeks posisi maksimum $t^*_f = \arg\max_t c_{f,t}^{(k)}$ untuk modul Intrinsic XAI):
     $$m_f^{(k)} = \max_{t} c_{f,t}^{(k)}, \quad \mathbf{p}^{(k)} \in \mathbb{R}^{B \times 128}$$
   - **Konkatenasi Vektor Fitur Bersama (Persamaan III.1):**
     $$\mathbf{z} = \left[\mathbf{p}^{(2)} \;\|\; \mathbf{p}^{(3)} \;\|\; \mathbf{p}^{(4)}\right] \in \mathbb{R}^{B \times 384}$$
   - *(Varian Ablasi `task_specific_cnn=True`)*: Mendukung pemisahan cabang `cnn_sentiment` dan `cnn_emotion` untuk menguji *Shared CNN* vs *Split CNN*.
4. **Dual Task-Specific Classification Heads (`ClassificationHead`):**
   - Masing-masing kepala terdiri dari `Dropout(0.3) → Linear(384 → 128) → ReLU → Dropout(0.3) → Linear(128 → C_t)`:
     - **Head 1 — Analisis Sentimen (`sentiment_head`, $C_{\text{sent}} = 3$):** `["Positif", "Netral", "Negatif"]` (Persamaan III.2).
     - **Head 2 — Deteksi Emosi (`emotion_head`, $C_{\text{emo}} = 6$):** `["Senang", "Antusias", "Netral", "Bingung", "Bosan", "Frustrasi"]` (Persamaan III.3).
     - **Head 3 Opsional — Ablasi Dimensi Interaksi (`aspect_head`, $C_{\text{asp}} = 4$, aktif saat `enable_aspect_head=True`):** `["konten_materi", "antarmuka_ui", "sistem_teknis", "metode_interaksi"]`.

### 4.2 Fungsi Objektif Multitask & Regularisasi Konsistensi (`ml/src/emolearn_ml/models/losses.py`)

Diimplementasikan pada kelas `MultitaskConsistencyLoss` sesuai **Persamaan III.4–III.8**:

1. **Loss Total (Persamaan III.4):**
   $$\mathcal{L}_{\text{total}} = \lambda_{\text{emo}}\,\mathcal{L}_{\text{emo}} + \lambda_{\text{sent}}\,\mathcal{L}_{\text{sent}} + \lambda_{\text{cons}}\,\mathcal{L}_{\text{cons}}$$
   - Bobot statis default (`ml/configs/mtl_bert_cnn.yaml`): $\lambda_{\text{emo}} = 0,60$, $\lambda_{\text{sent}} = 0,30$, $\lambda_{\text{cons}} = 0,10$ (dan $\lambda_{\text{asp}} = 0,15$ pada ablasi 3 kepala).
   - Mendukung mode ablasi **Homoscedastic Uncertainty Weighting** (`use_uncertainty_weighting=True`, Kendall dkk. / Vandenhende dkk., 2022 — Persamaan II.7) dengan parameter terlatih $\log \sigma^2_{\text{emo}}$ dan $\log \sigma^2_{\text{sent}}$.
2. **Class-Weighted Cross-Entropy dengan Label Smoothing ($\varepsilon = 0,05$, Persamaan III.5–III.6):**
   Menangani ketimpangan kelas pada data refleksi siswa nyata (terutama kelas `Frustrasi` dan `Bosan`).
3. **Matriks Pemetaan Hierarkis $\mathbf{M} \in \{0,1\}^{3 \times 6}$ (Persamaan III.7):**
   $$\mathbf{M} = \begin{bmatrix} 1 & 1 & 0 & 0 & 0 & 0 \\ 0 & 0 & 1 & 0 & 0 & 0 \\ 0 & 0 & 0 & 1 & 1 & 1 \end{bmatrix}$$
   Baris: `[Positif, Netral, Negatif]`; Kolom: `[Senang, Antusias, Netral, Bingung, Bosan, Frustrasi]`.
4. **Hierarchical Consistency Loss via Divergensi KL (Persamaan III.8):**
   $$\mathcal{L}_{\text{cons}} = D_{\text{KL}}\!\left(\hat{\mathbf{p}}_{\text{sent}} \;\middle\|\; \mathbf{M}\hat{\mathbf{p}}_{\text{emo}}\right)$$
   Mendorong distribusi probabilitas kepala Sentimen agar selaras secara semantik dengan agregasi probabilitas 6 emosi dari kepala Emosi.

### 4.3 Konfigurasi Pelatihan & Model Pembanding

| Kode | Nama Model | Implementasi File | Tujuan Evaluasi |
|---|---|---|---|
| **B1** | TF-IDF (1–2 gram) + LinearSVC | Baseline konvensional (1 model per tugas) | Pembanding *machine learning* klasik |
| **B2** | TF-IDF (1–2 gram) + Logistic Regression | Baseline konvensional + deteksi *shortcut* | Pembanding probabilistik & uji audit D1 |
| **B3** | Single-Task IndoBERT Linear (`[CLS]`) | `ml/src/emolearn_ml/models/stl_bert_cnn.py` (`SingleTaskIndoBERTLinear`) | Mengukur kontribusi lapisan 1D-CNN |
| **B4** | Single-Task IndoBERT-CNN | `ml/src/emolearn_ml/models/stl_bert_cnn.py` (`SingleTaskIndoBERTCNN`) | Mengukur kontribusi murni Multitask Learning |
| **H1** | **Multitask IndoBERT-CNN + Consistency Loss** | `ml/src/emolearn_ml/models/mtl_bert_cnn.py` (`MultitaskIndoBERTCNN`) | **Model Usulan Utama** (2-Head + Ablasi 3-Head) |

**Konfigurasi Hiperparameter (`ml/configs/mtl_bert_cnn.yaml` & Bab 3.6.3):**
- Optimizer: `AdamW` (`lr_backbone = 2e-5`, `lr_head = 1e-3`, `weight_decay = 0.01`, `warmup_ratio = 0.10`, presisi campuran `fp16` pada CUDA).
- Rentang tuning eksperimen GPU: `lr ∈ [1e-5, 5e-5]`, `batch_size ∈ {16, 32}`, `max_epochs = 10` dengan *early stopping* berbasis Macro-F1 validasi nyata.
- Pelatihan 2 Tahap: **Tahap 1** inisialisasi pada `Dataset_Refleksi_Siswa_v2.csv` (`12.000` baris); **Tahap 2** *fine-tuning* pada `train_real` (data nyata siswa SMP + elisitasi).

---

## 5. Algoritma Explainable AI (XAI) Berlapis (`ml/src/emolearn_ml/xai/`)

Sistem mengimplementasikan **3 metode XAI yang saling melengkapi** (sesuai Tabel 2.3 & Subbab 3.7 Bab III):

### 5.1 Lapis 1 (Intrinsik / Struktural): Atribusi Aktivasi N-Gram CNN (`cnn_attribution.py`)
- Memanfaatkan langsung nilai aktivasi maksimum $m_f$ dan posisi indeks $\arg\max$ token $t^*_f$ yang disimpan sebelum *Global Max-Pooling*.
- Menghitung bobot efektif linear dari filter $f$ menuju logit kelas target $c$ pada `ClassificationHead` (`W_eff = fc2.weight @ fc1.weight`):
  $$s_f^{(c)} = m_f \cdot w_{f \to c}$$
- Memetakan jendela subword $[t^*_f, t^*_f + k - 1]$ kembali ke substring teks asli melalui `offset_mapping`, menyaring token spesial `[CLS]`/`[SEP]`, lalu memilih **Top-3 Trigger N-Grams** ($s_f^{(c)} > 0$).
- **Kelebihan:** Nol biaya inferensi tambahan (*zero overhead*), menunjuk frasa lokal utuh ($k \in \{2,3,4\}$).

### 5.2 Lapis 2 (Pascahoc Berbasis Gradien — Default Dasbor): Layer Integrated Gradients (`integrated_gradients.py`)
- Menghitung integral gradien logit kelas target (untuk kepala `emotion` maupun `sentiment`) terhadap lapisan *word embedding* IndoBERT sepanjang lintasan interpolasi dari baseline token `[PAD]` ($x'$) ke input aktual ($x$) dengan aproksimasi Riemann $m = 24$ langkah (rentang 20–32, Persamaan II.8–II.9):
  $$\text{IG}_i(x) \approx (x_i - x'_i) \times \frac{1}{m} \sum_{j=1}^{m} \frac{\partial F\!\left(x' + \frac{j}{m}(x - x')\right)}{\partial x_i}$$
- **Agregasi Subword-ke-Kata (`word_aggregator.py`, Persamaan III.11):** Skor token WordPiece yang tumpang tindih dengan karakter suatu kata utuh dijumlahkan dan dinormalisasi ke rentang $[-1, +1]$ agar ramah dibaca guru di komponen *XAI Token Highlighter*.

### 5.3 Lapis 3 (Pascahoc Agnostik Model — Pembanding & On-Demand): LIME (`lime_explainer.py`)
- Menerapkan perturbasi penghapusan kata (*leave-one-out* + *random coalition sampling*) di sekitar kalimat siswa untuk mengestimasi kontribusi lokal tiap kata tanpa membutuhkan gradien (Persamaan II.10).
- Dapat diakses langsung oleh guru/peneliti melalui endpoint `POST /v1/explain/compare` dan modal **Bandingkan Metode XAI (CNN vs IG vs LIME)** di aplikasi EmoLearn.

### 5.4 Metrik Evaluasi Kuantitatif XAI (`evaluate_xai.py`)
1. **Comprehensiveness ($\uparrow$ semakin tinggi semakin setia, Persamaan II.11):**
   $$\text{Comp}(x, r_k) = P(y = \hat{y} \mid x) - P(y = \hat{y} \mid x \setminus r_k)$$
   diukur pada $k \in \{10\%, 20\%, 30\%\}$ kata teratas dan dibandingkan dengan penghapusan kata acak (*random baseline*).
2. **Sufficiency ($\downarrow$ semakin rendah semakin setia, Persamaan II.12):**
   $$\text{Suff}(x, r_k) = P(y = \hat{y} \mid x) - P(y = \hat{y} \mid r_k)$$
3. **Kesepakatan Antarmetode & Human Plausibility (`compute_rationale_iou`, Persamaan III.12):**
   $$\text{IoU}(R_{\text{XAI}}, R_{\text{manusia}}) = \frac{|R_{\text{XAI}} \cap R_{\text{manusia}}|}{|R_{\text{XAI}} \cup R_{\text{manusia}}|}$$
   menggunakan kolom `frasa_rasional` yang ditandai anotator pada aplikasi EmoLearn.

---

## 6. Protokol Evaluasi, Metrik & Uji Statistik

| Skenario | Latih → Uji | Peran dalam Bab IV Tesis |
|---|---|---|
| **S1** | Sintetis v2 → Sintetis v2 | *Sanity check* alur komputasi & deteksi *shortcut* (bukan bukti klaim performa utama) |
| **S2** | Sintetis v2 → Data nyata (*zero-shot*) | Mengukur generalisasi lintas domain (*transfer learning* sintetis → nyata) |
| **S3** | Data nyata (5-fold *stratified grouped CV*) | Estimasi performa dalam domain nyata beserta rerata ± simpangan baku |
| **S4** | Sintetis v2 (Tahap 1) + `train_real` (Tahap 2) → `gold_test` | **Angka Utama Tesis** (Macro-F1 Emosi ≥ 0,70; Macro-F1 Sentimen ≥ 0,80; SECR ≥ 95%; uji McNemar $p < 0,05$; 95% Bootstrap CI) |

- **Metrik Klasifikasi (`evaluate.py`):** Accuracy, Macro-Precision, Macro-Recall, **Macro-F1 (utama)**, Weighted-F1, Confusion Matrix ($3 \times 3$ dan $6 \times 6$).
- **Metrik Konsistensi Multitask:** $\text{SECR} = \frac{1}{N}\sum_{i=1}^{N} \mathbb{I}(\hat{y}_{\text{sent}, i} = \text{map}(\hat{y}_{\text{emo}, i}))$.
- **Uji Statistik:** Uji McNemar $\chi^2$ untuk perbandingan berpasangan (H1 vs B3/B4), Bootstrap 95% CI, Cohen's Kappa ($\kappa \ge 0,60$) untuk reliabilitas 2 anotator, serta System Usability Scale ($\text{SUS} \ge 68$) untuk purwarupa EmoLearn.

---

## 7. Arsitektur Purwarupa EmoLearn & Mesin Rekomendasi

### 7.1 Arsitektur Layanan & Kontrak API
- **Frontend & Backend Web (`web/`):** Laravel 12 (PHP 8.4), Blade + Tailwind CSS + Alpine.js + Chart.js, PostgreSQL 16 (dengan kolom `jsonb` untuk probabilitas, frasa pemicu, dan atribusi token XAI), Redis Queue.
- **Layanan Inferensi ML & XAI (`ml/src/emolearn_ml/serve/app.py`):** FastAPI dengan autentikasi header internal `X-Service-Token`, menyediakan:
  - `GET /health`
  - `GET /v1/model/info`
  - `POST /v1/predict` (batch hingga 32 refleksi → mengembalikan `sentiment`, `emotion`, `consistency`, `xai {trigger_ngrams_emotion, trigger_ngrams_sentiment, token_attributions, summary_explanation}`, `needs_review`)
  - `POST /v1/explain/compare` (komparasi CNN N-Gram vs IG vs LIME + Faithfulness)
  - `POST /v1/reload`
- **Keamanan Produksi (Hardened):**
  - Autentikasi penuh berbasis email & kata sandi ter-hash (`bcrypt`), *rate limiting* `throttle:10,1`, pengecekan status `is_active`, tanpa bypass/demo login.
  - Otorisasi RBAC ketat (`admin`, `guru`, `murid`) dengan proteksi kepemilikan sesi/kelas (anti-IDOR), sanitasi XSS (`x-text` pada token XAI), pencegahan *CSV formula injection* pada ekspor, serta *Audit Log* otomatis.

### 7.2 Mesin Rekomendasi Berbasis Aturan + Bukti XAI (`web/app/Services/RecommendationEngine.php`)
Selaras dengan **Tabel 3.9 Bab III** (default $N_{\min} = 5$, konfigurable oleh Admin):
1. **Bingung ≥ 30%** → Rekomendasi *Konten Materi* (contoh bertahap/*worked example*, glosarium) + Top-3 frasa XAI.
2. **Bosan ≥ 30%** → Rekomendasi *Metode Interaksi* (*micro-learning*, kuis interaktif) + Top-3 frasa XAI.
3. **Frustrasi ≥ 20%** → Rekomendasi *Sistem Teknis / Antarmuka* (stabilitas aplikasi, *auto-save*, toleransi waktu) + Top-3 frasa XAI.
4. **Respons Negatif pada Antarmuka UI ≥ 25%** → Rekomendasi *Ergonomi UI* (responsivitas layar ponsel).
5. **Sentimen Positif ≥ 60%** → Rekomendasi *Praktik Baik* (dokumentasikan & pertahankan media/metode).
6. **Skala Pemahaman < 3 namun Sentimen Positif** → Rekomendasi *Validasi Kognitif-Afektif* (waspada *illusion of competence*, lakukan kuis diagnostik singkat).

---

## 8. Status Kejujuran Ilmiah (Data Terukur vs Pekerjaan GPU Selanjutnya)

### A. Sudah Terimplementasi & Terverifikasi (Status Saat Ini)
1. **Generator & Dataset Sintetis v2 (`12.000` baris):** Lulus *Dataset Lint* 100% (`0` kata rusak, `0` konflik label, `6` klausa lintas-kelas).
2. **Data Kuesioner Nyata SMP Semarang (`1.841` baris):** Sudah terkumpul dan dianalisis strukturnya; parser impor CSV `GoogleFormsImportService` sudah mendukung header asli & pemetaan label multi-emosi.
3. **Bootstrap Engine (`CalibratedMultitaskEngine` v1.0.0) pada Skenario S1 (`1.200` sampel uji sintetis v2, lihat `ml/artifacts/mtl_model_v1/metrics.json`):**
   - Emotion Macro-F1 (S1 *sanity check*): `1,000`
   - Sentiment Macro-F1 (S1 *sanity check*): `1,000`
   - Multitask SECR (S1): `1,000`
   - XAI Faithfulness (60 sampel S1): `emotion_comprehensiveness = 0,0299`, `emotion_sufficiency = 0,0640`
   - *(Ingat: angka S1 hanya bukti kelayakan alur komputasi, BUKAN klaim performa tesis!)*
4. **Kode PyTorch Arsitektur Utama & Pembanding (`mtl_bert_cnn.py`, `stl_bert_cnn.py`, `losses.py`, `cnn_attribution.py`, `integrated_gradients.py`, `lime_explainer.py`, `evaluate_xai.py`):** Sudah terstruktur dan siap dieksekusi pada server GPU kampus (`cuda`).
5. **Purwarupa Web Produksi EmoLearn:** Seluruh fitur 3 peran, keamanan produksi non-demo, inspektor XAI, impor CSV dinamis, dan pengujian otomatis PHPUnit + Python unittest lulus 100%.

### B. Langkah Eksperimen Berikutnya untuk Mengisi Tabel Bab IV
1. Lakukan pseudonimisasi & anotasi oleh 2 anotator independen pada sampel dataset kuesioner nyata (`1.841` baris) + data terelisitasi untuk kelas minoritas (`Frustrasi`, `Bosan`), lalu hitung **Cohen's Kappa ($\kappa$)**.
2. Jalankan pelatihan dan evaluasi penuh **B1, B2, B3, B4, dan H1 (serta 4 studi ablasi)** menggunakan bobot pralatih `indobenchmark/indobert-base-p1` pada server GPU kampus untuk skenario **S2, S3, dan S4**.
3. Hitung **Bootstrap 95% CI**, **uji signifikansi McNemar ($\chi^2, p$-value)**, serta evaluasi kuantitatif XAI (*Comprehensiveness*, *Sufficiency* vs *random baseline*, korelasi Spearman antar-metode, dan *Plausibility IoU*) pada `gold_test`.
4. Lakukan uji penerimaan pengguna & kuesioner **SUS** kepada guru dan siswa SMP menggunakan purwarupa EmoLearn yang telah di-deploy di VPS.
