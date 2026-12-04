# Panduan Pengguna EmoLearn — Peran Guru Pengampu

Panduan ini membantu **Guru Pengampu** dalam membuat sesi refleksi kelas, memantau kondisi sentimen dan emosi siswa, menafsirkan bukti kata kunci (*Explainable AI / XAI*), menindaklanjuti rekomendasi pembelajaran, serta mengimpor data dari Google Forms.

---

## 1. Masuk ke Dashboard Guru

1. Buka halaman `/login` **EmoLearn**.
2. Masukkan **Alamat Email** dan **Kata Sandi** akun Guru yang telah didaftarkan oleh Administrator, lalu klik **Masuk ke EmoLearn**.
3. Anda akan diarahkan ke **Dashboard Analitik Pembelajaran** (`/guru`).

> **Batasan Akses & Privasi (RBAC):** Anda hanya dapat melihat dan mengelola **sesi refleksi milik Anda sendiri** beserta respons siswa pada sesi tersebut. Setiap pembukaan detail jawaban siswa tercatat secara otomatis pada *Audit Log* demi menjaga etika privasi.

---

## 2. Navigasi Sidebar Guru

Pada bilah sisi kiri (*Collapsible Sidebar*, kategori **Analitik & Pembelajaran**):
1. **Dashboard Analitik:** Ringkasan KPI, grafik sentimen & emosi, rekomendasi perbaikan, serta peta masalah.
2. **Sesi Refleksi:** Daftar seluruh sesi yang Anda buat beserta kontrol buka/tutup sesi dan ekspor laporan CSV.
3. **Impor CSV Google Forms:** Mengimpor data kuesioner refleksi dari berkas CSV Google Forms dengan pemetaan kolom dinamis.
4. **Daftar Respons & Bukti XAI:** Melihat frasa pemicu utama per kategori emosi serta daftar refleksi siswa lengkap dengan sorotan kata kunci XAI.

---

## 3. Membuat & Mengelola Sesi Refleksi

1. Di bagian atas Dashboard Analitik, klik tombol **+ Buat Sesi Refleksi**.
2. Isi informasi sesi:
   - **Judul Sesi Refleksi (Wajib):** Contoh *"Pertemuan 5 — Sistem Persamaan Linear"*.
   - **Topik / Sub-materi (Opsional):** Ringkasan pokok bahasan.
   - **Kelas & Mata Pelajaran (Wajib):** Pilih rombel dan mapel yang diampu.
   - **Pilihan Media Digital untuk Siswa:** Centang media yang digunakan pada sesi ini (misal *Quizizz, Scratch, Canva, LKPD Digital, Google Classroom*).
3. Klik **Simpan & Buka Sesi**. Sesi langsung tampil di beranda siswa pada kelas terkait.
4. Untuk menutup pengisian setelah jam pelajaran selesai, buka tab **Sesi Refleksi** atau halaman detail sesi, lalu klik **Tutup Sesi Refleksi**.

---

## 4. Memahami 4 Tab Dashboard Analitik Guru

Gunakan filter **Pilih Sesi Refleksi** di pojok kanan atas untuk menganalisis seluruh sesi sekaligus atau fokus pada satu sesi tertentu.

### Tab 1: `Ringkasan & Rekomendasi`
- **5 Kartu KPI Utama:**
  - *Total Refleksi Siswa* (jumlah respons teranalisis).
  - *Sentimen Positif*, *Sentimen Netral*, dan *Sentimen Negatif* (persentase dan jumlah siswa).
  - *Keselarasan Sentimen & Emosi* (ikon `?` menampilkan penjelasan metrik konsistensi SECR).
- **2 Grafik Utama:**
  - **Sebaran Sentimen Kelas** (grafik Donat 3 kelas: *Positif, Netral, Negatif*).
  - **Peta Emosi Belajar Siswa (6 Kategori)** (grafik Batang: *Senang, Antusias, Netral, Bingung, Bosan, Frustrasi* berdasarkan *Control-Value Theory*, Pekrun).
- **Rekomendasi Perbaikan Pembelajaran:**
  - Kartu rekomendasi disusun berdasarkan prioritas (**Prioritas Tinggi**, **Perlu Perhatian**, **Praktik Baik**).
  - Setiap kartu mencantumkan **target pihak** (*Guru / Pengembang / Admin*), **bukti kata/frasa siswa**, dan **saran aksi konkret** (termasuk peringatan bila siswa bersentimen positif tetapi pemahaman materi < 3).
  - Setelah rekomendasi diterapkan di kelas, klik **✓ Tandai Ditindaklanjuti** untuk mencatat tindak lanjut.

### Tab 2: `Peta Masalah (Dimensi & Media)`
- **Heatmap 4 Dimensi Interaksi Pembelajaran × Emosi:**
  - Memetakan jumlah siswa pada 4 dimensi: *Isi & Penjelasan Materi*, *Tampilan & Menu Antarmuka*, *Kondisi Teknis Aplikasi & Jaringan*, dan *Cara Kegiatan, Tugas & Diskusi*.
- **Heatmap Media Pembelajaran Digital × Emosi:**
  - Membandingkan respons emosional siswa di tiap media yang dipakai.
- **Cara Membaca Warna:** Sel putih (`0`) berarti kosong, hijau menunjukkan dominasi emosi positif, sedangkan kuning hingga merah pekat menandakan titik hambatan belajar yang perlu segera ditangani.

### Tab 3: `Bukti XAI & Respons Siswa`
- **Frasa Pemicu Utama per Kategori Emosi:** Menampilkan kata/frasa lokal hasil ekstraksi *Multi-Kernel 1D-CNN (k ∈ {2, 3, 4})* beserta frekuensi kemunculannya.
- **Daftar Respons Siswa & Sorotan Kata Kunci XAI:**
  - Gunakan filter cepat (`Semua`, `Negatif`, `Positif`) untuk menyaring respons.
  - Gunakan tombol toggle **Emosi** / **Sentimen** pada tiap kartu untuk melihat kata mana yang paling memengaruhi keputusan AI (arahkan kursor ke kata yang disorot untuk melihat skor atribusinya).
  - **Alur Human-in-the-Loop:** Jika Anda merasa label AI kurang sesuai konteks kelas, klik **⚑ Tandai untuk Review/Anotasi** agar respons tersebut masuk ke antrian verifikasi Admin/Peneliti, atau klik **Buka Inspektor Detail & Koreksi →** untuk langsung mengoreksinya.

### Tab 4: `Sesi Refleksi`
- Menampilkan seluruh daftar sesi Anda beserta jumlah respons, status aktif/ditutup, tombol **CSV** (ekspor laporan sesi), tombol **Tutup/Buka**, dan tombol **Inspeksi XAI →**.

---

## 5. Menggunakan Inspektor Detail Sesi & Komparasi Metode XAI

Pada halaman detail sesi (`/guru/sesi/{id}`):
1. **Inspektor XAI per Siswa:** Menampilkan sorotan kata kunci, frasa pemicu 1D-CNN, dan ringkasan penjelasan dalam bahasa Indonesia.
2. **Bandingkan Metode XAI (`CNN vs IG vs LIME`):** Klik tautan **Bandingkan Metode XAI (CNN vs IG vs LIME) →** untuk membuka modal perbandingan *Layer Integrated Gradients* vs *LIME* beserta skor *Comprehensiveness* (↑) dan *Sufficiency* (↓).
3. **Koreksi Label Langsung:** Klik **✏️ Koreksi Label**, pilih label Emosi dan Sentimen yang tepat, opsional isi *Frasa Bukti Manusia* (dipisahkan koma), lalu klik **Simpan Koreksi**. Sistem otomatis mencatat anotasi dan menghitung ulang rekomendasi sesi.
4. **Ekspor Laporan CSV:** Klik **⬇ Ekspor Laporan CSV** di kanan atas untuk mengunduh rekap refleksi lengkap beserta skor sentimen, emosi, frasa pemicu XAI, dan ringkasan (dilindungi dari *CSV formula injection*).

---

## 6. Mengimpor Data CSV Google Forms

Jika refleksi dikumpulkan melalui Google Forms (seperti kuesioner *Refleksi Penggunaan Media Digital*):
1. Ekspor hasil Google Sheets menjadi berkas `.csv` (*File → Download → Comma Separated Values*).
2. Buka menu **Impor CSV Google Forms** di sidebar kiri.
3. **Langkah 1:** Pilih **Sesi Refleksi Tujuan**, unggah berkas `.csv` (maksimal 5 MB, hingga 2.000 baris per batch), lalu klik **Baca & Pratinjau Kolom →**.
4. **Langkah 2 (Pemetaan Kolom Dinamis):** Sistem akan menebak otomatis pemetaan kolom yang sesuai, misalnya:
   - *Kolom Teks Refleksi (Wajib):* `Ceritakan cara rinci pengalamanmu...`
   - *Kolom Nama/Email/NIS:* `Nama Lengkap`
   - *Kolom Media Pembelajaran:* `Jenis Interaksi Media Pembelajaran`
   - *Kolom Dimensi Interaksi:* *(opsional, default Konten Materi)*
   - *Kolom Emosi Mandiri:* `Bagaimana perasaanmu saat menggunakan media pembelajaran digital tersebut` *(sistem otomatis memetakan label multi-pilihan seperti `Senang/suka, Antusias/Bersemangat, Frustasi` ke 6 kelas emosi standar)*.
5. Periksa pratinjau 5 baris pertama, lalu klik **✓ Proses Impor & Jalankan Analisis Otomatis**.

---

## 7. Keamanan & Ubah Kata Sandi

- Klik profil Anda di kanan atas → **Ubah Kata Sandi** untuk memperbarui kata sandi berkala (minimal 8 karakter).
- Selalu klik **Keluar** setelah selesai memakai komputer bersama.
