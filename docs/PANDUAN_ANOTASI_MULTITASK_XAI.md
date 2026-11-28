# Panduan Anotasi Data Refleksi Interaksi Pembelajaran Digital (Multitask & XAI)

**Judul Penelitian:** Pengembangan Multitask IndoBERT-CNN Berbasis Explainable AI untuk Analisis Sentimen dan Deteksi Emosi Siswa pada Interaksi Pembelajaran Digital

---

## 1. Tujuan Anotasi

Dokumen ini menjadi pedoman bagi dua anotator independen (*Annotator A* dan *Annotator B*) dalam melabeli data refleksi siswa nyata maupun data terelisitasi (*Gold Test Set*) pada tiga komponen:
1. **Label Emosi Belajar (6 Kelas):** `Senang`, `Antusias`, `Netral`, `Bingung`, `Bosan`, `Frustrasi`
2. **Label Sentimen Makro (3 Kelas):** `Positif`, `Netral`, `Negatif`
3. **Frasa Rasional (XAI Ground-Truth Rationale):** 1–3 kata/frasa di dalam teks siswa yang menjadi bukti utama pemilihan label emosi tersebut (digunakan untuk mengevaluasi *Plausibility / Token Rationale IoU* dari metode Explainable AI).

---

## 2. Definisi 6 Kelas Emosi Belajar (Pekrun Control-Value Theory)

| Kelas Emosi | Kutub Sentimen | Definisi Operasional pada Interaksi Pembelajaran Digital | Contoh Indikator Leksikal |
|---|---|---|---|
| **Senang** | Positif | Perasaan puas, lega, nyaman, dan gembira karena materi dapat dipahami dengan baik atau antarmuka/media berjalan lancar. | *paham, lega, nyaman, jelas, runtut, lancar, enak dilihat* |
| **Antusias** | Positif | Dorongan rasa ingin tahu tinggi, tertantang, bersemangat tinggi, dan ketagihan untuk mengeksplorasi materi/fitur lebih lanjut. | *seru, tertantang, ketagihan, penasaran, semangat, pengen coba lagi* |
| **Netral** | Netral | Pernyataan deskriptif/faktual mengenai pelaksanaan kegiatan belajar tanpa muatan afektif positif maupun negatif yang menonjol. | *sesuai jadwal, selesai diikuti, sepuluh soal, diunduh, seperti biasa* |
| **Bingung** | Negatif | Ketidakpastian kognitif akibat alur penjelasan yang loncat-loncat, istilah asing, instruksi ambigu, atau navigasi UI yang membingungkan. | *belum paham, bingung, pusing, ragu, rancu, ambigu, loncat-loncat* |
| **Bosan** | Negatif | Penurunan gairah/atensi belajar (*deactivating negative emotion*) karena materi/metode monoton, satu arah, repetitif, atau terlalu panjang. | *bosan, jenuh, ngantuk, monoton, satu arah, gitu-gitu terus, suntuk* |
| **Frustrasi** | Negatif | Ketegangan/kemarahan emosional (*activating negative emotion*) akibat hambatan teknis berulang (*error, force close, gagal upload*), waktu kuis tidak wajar, atau soal yang mustahil diselesaikan. | *kesal, emosi, stres, putus asa, menyerah, force close, error, hilang* |

---

## 3. Pedoman Batas Antar-Kelas (*Boundary Cases*)

1. **Bingung vs Frustrasi:**
   - Pilih **Bingung** jika siswa fokus pada *ketidakpahaman materi/instruksi* tetapi masih bertanya atau mencari kejelasan.
   - Pilih **Frustrasi** jika ketidakpahaman atau gangguan teknis sudah memicu *reaksi emosional kuat* (kesal, panik, ingin menyerah, capek hati).
2. **Bosan vs Netral:**
   - Pilih **Netral** jika siswa sekadar melaporkan aktivitas secara datar tanpa keluhan.
   - Pilih **Bosan** jika terdapat keluhan kejenuhan, kantuk, atau sifat media yang monoton/repetitif.
3. **Senang vs Antusias:**
   - Pilih **Senang** untuk kepuasan/kelegaan atas hasil atau kejelasan saat ini.
   - Pilih **Antusias** jika ada orientasi aktif ke depan (ingin mencoba lagi, tertantang, bersemangat tinggi).

---

## 4. Definisi 4 Dimensi Interaksi Pembelajaran Digital

- **`konten_materi`** (*Learner–Content Interaction*): Kualitas penjelasan, kedalaman contoh soal, kejelasan modul/video.
- **`antarmuka_ui`** (*Learner–Interface Interaction*): Tata letak menu, keterbacaan font, responsivitas tombol di layar ponsel/laptop.
- **`sistem_teknis`** (*Learner–System Interaction*): Kecepatan *loading*, kestabilan server LMS, fitur *auto-save*, unggah berkas, audio/video.
- **`metode_interaksi`** (*Learner–Activity/Instructor Interaction*): Format penugasan, alokasi waktu kuis, diskusi kelompok, *gamifikasi*, umpan balik guru.

