# Panduan Pengguna EmoLearn — Peran Admin & Peneliti

Panduan ini ditujukan bagi **Administrator Sistem & Peneliti** untuk mengelola akun pengguna, data master sekolah, versi model *Multitask IndoBERT-CNN*, antrian verifikasi/anotasi (*Human-in-the-Loop*), konfigurasi ambang rekomendasi, ekspor dataset anonim, serta pengamanan produksi.

---

## 1. Akses & Ruang Lingkup Admin

1. Masuk melalui `/login` menggunakan email dan kata sandi Administrator terverifikasi.
2. Setelah login, Anda diarahkan ke **Panel Admin & Tata Kelola Riset** (`/admin`).
3. Pada sidebar kiri terdapat dua kategori menu:
   - **TATA KELOLA RISET:** `Panel Admin & Model MTL`, `Antrian Review / Anotasi` (disertai lencana jumlah sampel menunggu), `Konfigurasi & Media`, dan `Data Master & Audit Log`.
   - **PEMANTAUAN:** `Dashboard Analitik Guru` (melihat agregat lintas seluruh sesi guru) dan `Impor CSV`.

> **Keamanan Produksi:** Seluruh fitur *login demo tanpa kata sandi* dan *role switcher* telah dihapus. Setiap perpindahan akun atau pendaftaran pengguna baru wajib melalui mekanisme autentikasi resmi.

---

## 2. Mengelola 4 Tab Workspace Admin

### Tab 1: `Ringkasan & Model MTL`
- **6 Kartu KPI Sekolah & Riset:** Menampilkan jumlah Siswa Terdaftar, Guru Pengampu, Kelas SMP, Mata Pelajaran, Media Digital, serta kartu interaktif **Antrian Review/Anotasi** (klik untuk langsung menuju Tab 2).
- **Registri Versi Model Multitask IndoBERT-CNN & Evaluasi Kuantitatif XAI:**
  - Menampilkan setiap versi model beserta metrik presisi 3 desimal (`JetBrains Mono`):
    - **Macro-F1 Sentimen** (target *gold test* ≥ `0.800`).
    - **Macro-F1 Emosi** (target *gold test* ≥ `0.700`).
    - **SECR** (*Sentiment-Emotion Consistency Rate*, gerbang aktivasi ≥ `0.900`, target tesis ≥ `0.950`).
    - **Comprehensiveness (↑)** dan **Sufficiency (↓)** (metrik *faithfulness* XAI).
  - Klik tombol **Aktifkan** untuk mengganti versi model aktif setelah artefak model baru dari server GPU kampus selesai dievaluasi.
- **Ekspor Dataset Anonim:** Klik tombol **Ekspor Dataset Anonim** di kanan atas untuk mengunduh CSV ber-pseudonim (`anonymous_id` berbasis SHA-256, tanpa nama/NIS/email siswa) yang memuat `text`, `label_emotion`, `label_sentiment`, `aspect_interaction`, `source`, `label_status` (`verified_gold` / `auto_predicted`), dan `xai_top_trigger` untuk *retraining* di GPU kampus.

### Tab 2: `Antrian Review & Anotasi`
- Menampung refleksi yang memenuhi salah satu kriteria:
  1. Tingkat keyakinan (*confidence*) emosi < 0,60 atau sentimen < 0,65,
  2. Selisih probabilitas top-1 dan top-2 emosi < 0,15,
  3. Prediksi Sentimen dan Emosi tidak konsisten (`is_consistent = false`),
  4. Emosi mandiri siswa berbeda dari prediksi model, atau
  5. Ditandai secara manual oleh Guru melalui tombol **Tandai untuk Review/Anotasi**.
- **Verifikasi Langsung (*Inline Annotation*):**
  1. Baca teks refleksi siswa beserta prediksi AI.
  2. Pilih **Verifikasi Emosi** (6 kelas) dan **Sentimen** (3 kelas).
  3. Isi kolom **Frasa Bukti (XAI Rationale)** dengan 1–3 frasa kunci penyebab emosi (dipisahkan koma) sebagai *ground-truth* evaluasi *Plausibility* XAI.
  4. Klik **✓ Verifikasi**. Label tersimpan di tabel `anotasi`, prediksi diperbarui, status `needs_review` dibersihkan, dan rekomendasi sesi terkait dihitung ulang.

### Tab 3: `Konfigurasi Ambang & Media`
- **Konfigurasi Ambang Mesin Rekomendasi:**
  - Mengatur persentase minimal pemicu rekomendasi: **Ambang Bingung (%)** (default `30`), **Ambang Bosan (%)** (default `30`), **Ambang Frustrasi (%)** (default `20`), serta **Sampel Minimum (N<sub>min</sub>)** (default `5` sesuai Bab III Tabel 3.9).
  - Klik **Simpan Pengaturan Ambang** untuk menerapkan perubahan (tercatat di *Audit Log*).
- **Katalog Media Pembelajaran Digital:**
  - Tambahkan media baru sekolah (misal *Wordwall, Padlet, GeoGebra*) dengan mengisi nama media dan kategorinya (`kuis`, `video`, `lms`, `simulasi`, `dokumen`), lalu klik **+ Tambah**.

### Tab 4: `Data Master & Audit Log`
- **Manajemen Akun Pengguna:**
  - Klik **+ Tambah Akun** untuk mendaftarkan akun baru (*Siswa SMP*, *Guru Pengampu*, atau *Admin & Peneliti*) dengan kata sandi minimal 8 karakter.
  - Klik tombol status **Aktif / Nonaktif** pada baris pengguna untuk menonaktifkan atau mengaktifkan kembali akses login suatu akun tanpa menghapus riwayat datanya (akun Anda sendiri terlindungi agar tidak tidak sengaja dinonaktifkan).
- **Manajemen Kelas & Mata Pelajaran:**
  - Gunakan form cepat `+` untuk menambahkan rombel kelas baru (misal `IX-A`, tahun ajaran `2026/2027`) dan mata pelajaran baru beserta kodenya.
- **Audit Log Aktivitas Sistem:**
  - Memantau jejak audit secara kronologis: `login`, `logout`, `ubah_password`, `buat_sesi_refleksi`, `lihat_detail_sesi_dan_jawaban_siswa`, `koreksi_label_multitask`, `tandai_review_anotasi`, `impor_csv_google_forms`, `ubah_ambang_rekomendasi`, `tambah_pengguna`, dan `ekspor_dataset_anonim_multitask`.

---

## 3. Daftar Periksa Keamanan Sebelum Publikasi ke VPS

Sebelum memublikasikan **EmoLearn** ke server/VPS yang dapat diakses publik, pastikan hal-hal berikut sudah diterapkan pada berkas `web/.env` dan `docker-compose.yml`:

1. **Mode Produksi Laravel:**
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://domain-emolearn-anda.id
   ```
2. **Kata Sandi Kuat untuk Seeder & Layanan Internal:**
   - Ubah seluruh variabel rahasia sebelum menjalankan `php artisan db:seed`:
     ```env
     SEED_ADMIN_PASSWORD=<kata-sandi-kuat-admin>
     SEED_GURU_PASSWORD=<kata-sandi-kuat-guru>
     SEED_MURID_PASSWORD=<kata-sandi-kuat-siswa>
     ML_SERVICE_TOKEN=<token-acak-panjang-minimal-32-karakter>
     DB_PASSWORD=<kata-sandi-kuat-postgresql>
     ```
   - Pada lingkungan `APP_ENV=production`, `DatabaseSeeder` **tidak** membuat data refleksi sampel dan hanya menyiapkan master data, model aktif, serta akun awal dengan kata sandi dari `.env`.
3. **HTTPS & Proteksi Jaringan:**
   - Pasang sertifikat SSL/TLS (Let's Encrypt / Nginx Reverse Proxy) agar kredensial login terenkripsi.
   - Jangan membuka port FastAPI (`8001`) dan PostgreSQL (`5432`) ke internet publik; batasi hanya pada jaringan internal Docker Compose.
4. **Rate Limiting Login:** Endpoint `POST /login` sudah dibatasi maksimal **10 percobaan per menit per IP** (`throttle:10,1`).
5. **Backup Berkala:** Jadwalkan pencadangan basis data PostgreSQL (`pg_dump`) harian dan arsipkan artefak model pada `ml/artifacts/`.
