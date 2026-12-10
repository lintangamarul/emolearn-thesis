# Daftar Akun Login Siswa (64 Siswa) — EmoLearn

Dokumentasi ini berisi daftar lengkap **username (email)** dan **kata sandi awal** untuk seluruh **64 siswa** (2 kelas × 32 siswa) yang terdaftar melalui seeder [`SiswaRosterSeeder.php`](../web/database/seeders/SiswaRosterSeeder.php).

---

## 1. Cara Menjalankan Seeder Akun Siswa

Masuk ke folder `web/` di terminal, lalu jalankan salah satu perintah berikut:

- **Menambahkan/memperbarui 64 akun siswa saja (tanpa menghapus data lain):**
  ```bash
  php artisan db:seed --class=SiswaRosterSeeder
  ```
- **Menjalankan seluruh seeder dari awal (Admin, Guru, 64 Siswa, Media, Sesi):**
  ```bash
  php artisan migrate --seed
  ```

---

## 2. Pola Kredensial Login Siswa

- **Halaman Login:** `http://127.0.0.1:8000/login` *(atau URL server produksi Anda)*
- **Format Email (Username):** `<NISN>@siswa.emolearn.id`
- **Format Password Awal:** `Siswa#<4_digit_terakhir_NISN>` *(10 karakter, unik untuk setiap siswa)*
- **Catatan:** Tanda administratif `*)` pada lembar daftar asli dibersihkan agar tampilan nama di aplikasi rapi. Setelah login pertama kali, siswa dianjurkan mengganti kata sandi melalui menu profil (**Ubah Kata Sandi**).

---

## 3. Daftar Login Kelas VIII-A (Daftar 1 — 32 Siswa)

| No | NISN | Nama Lengkap | Email (Username) | Password Awal |
|---:|---|---|---|---|
| 1 | `0123670849` | Abid Aqila Pranaja | `0123670849@siswa.emolearn.id` | `Siswa#0849` |
| 2 | `3123799648` | Adelia Riska Ramadhani | `3123799648@siswa.emolearn.id` | `Siswa#9648` |
| 3 | `0121750440` | Ahmad Alif Kurniawan | `0121750440@siswa.emolearn.id` | `Siswa#0440` |
| 4 | `0125082973` | Aprilia Dwi Maharany | `0125082973@siswa.emolearn.id` | `Siswa#2973` |
| 5 | `3127822455` | Cantika Keyla Oktavia | `3127822455@siswa.emolearn.id` | `Siswa#2455` |
| 6 | `3131033015` | Chelsea Angelica | `3131033015@siswa.emolearn.id` | `Siswa#3015` |
| 7 | `3124658744` | Clarizki Bintang Arbima | `3124658744@siswa.emolearn.id` | `Siswa#8744` |
| 8 | `0134858977` | Dayu Yudo | `0134858977@siswa.emolearn.id` | `Siswa#8977` |
| 9 | `3124164637` | Dennis Rafael Christian Soindemi | `3124164637@siswa.emolearn.id` | `Siswa#4637` |
| 10 | `0128664682` | Dwiky Aji Surya Putra | `0128664682@siswa.emolearn.id` | `Siswa#4682` |
| 11 | `3126176440` | Dzaka Naufal Akwa | `3126176440@siswa.emolearn.id` | `Siswa#6440` |
| 12 | `0123854573` | Fajar Aji Saputro | `0123854573@siswa.emolearn.id` | `Siswa#4573` |
| 13 | `3133102598` | Fatih Haryo Anandito | `3133102598@siswa.emolearn.id` | `Siswa#2598` |
| 14 | `3115291515` | Fraga Putra Wicaksono | `3115291515@siswa.emolearn.id` | `Siswa#1515` |
| 15 | `0125735419` | George Brilliant | `0125735419@siswa.emolearn.id` | `Siswa#5419` |
| 16 | `0132370047` | Gracea Pramudya Lyris | `0132370047@siswa.emolearn.id` | `Siswa#0047` |
| 17 | `0127572151` | Immanuel Putra Pratama | `0127572151@siswa.emolearn.id` | `Siswa#2151` |
| 18 | `0121477519` | Jalu Reza Firmansyah | `0121477519@siswa.emolearn.id` | `Siswa#7519` |
| 19 | `0124439366` | Janeta Ellya Putri Hendriyono | `0124439366@siswa.emolearn.id` | `Siswa#9366` |
| 20 | `0122900752` | Jeremy Yoellino Saputra | `0122900752@siswa.emolearn.id` | `Siswa#0752` |
| 21 | `0123215802` | Magdalena Setyaning Banowati | `0123215802@siswa.emolearn.id` | `Siswa#5802` |
| 22 | `3128423821` | Marchella Angellina Thiffany | `3128423821@siswa.emolearn.id` | `Siswa#3821` |
| 23 | `3123453964` | Meysak Kirana Putri Kuswanto | `3123453964@siswa.emolearn.id` | `Siswa#3964` |
| 24 | `3128847302` | Muhammad Arka Noviandra | `3128847302@siswa.emolearn.id` | `Siswa#7302` |
| 25 | `3128269736` | Muhammad Luthfi Ramadhan | `3128269736@siswa.emolearn.id` | `Siswa#9736` |
| 26 | `0124342599` | Nadatuzzahra Suyono | `0124342599@siswa.emolearn.id` | `Siswa#2599` |
| 27 | `0124278482` | Oktaviani Hasna Faadhilah | `0124278482@siswa.emolearn.id` | `Siswa#8482` |
| 28 | `0125125822` | Rafael Aditya | `0125125822@siswa.emolearn.id` | `Siswa#5822` |
| 29 | `3135697794` | Rafardhan Attala Azzam Sudiro | `3135697794@siswa.emolearn.id` | `Siswa#7794` |
| 30 | `0121223476` | Surya Panduning Teruna | `0121223476@siswa.emolearn.id` | `Siswa#3476` |
| 31 | `3121565751` | Zahratul Fadhilah | `3121565751@siswa.emolearn.id` | `Siswa#5751` |
| 32 | `3128936337` | Zanetha Zahra Fany | `3128936337@siswa.emolearn.id` | `Siswa#6337` |

---

## 4. Daftar Login Kelas IX-B (Daftar 2 — 32 Siswa)

| No | NISN | Nama Lengkap | Email (Username) | Password Awal |
|---:|---|---|---|---|
| 1 | `3123453171` | Abdan Maskur | `3123453171@siswa.emolearn.id` | `Siswa#3171` |
| 2 | `3122079834` | Aditya Yudha Pradana | `3122079834@siswa.emolearn.id` | `Siswa#9834` |
| 3 | `0129199572` | Alencia Nindya Cahyani | `0129199572@siswa.emolearn.id` | `Siswa#9572` |
| 4 | `0127307181` | Alya Afifah Yumairoh | `0127307181@siswa.emolearn.id` | `Siswa#7181` |
| 5 | `3134804534` | Annisa Maulidatul Imama | `3134804534@siswa.emolearn.id` | `Siswa#4534` |
| 6 | `0122461395` | Aqilla Salwa Marthadinta | `0122461395@siswa.emolearn.id` | `Siswa#1395` |
| 7 | `0127319680` | Ardhian Putra Ramadhan | `0127319680@siswa.emolearn.id` | `Siswa#9680` |
| 8 | `0131422178` | Arrumi Jenar Zaitunnisa | `0131422178@siswa.emolearn.id` | `Siswa#2178` |
| 9 | `0124885086` | Belinda Cantika Saputri Artawan | `0124885086@siswa.emolearn.id` | `Siswa#5086` |
| 10 | `0111771918` | Bima Raditya Samudra | `0111771918@siswa.emolearn.id` | `Siswa#1918` |
| 11 | `3124374766` | Daffa Anggara Putra | `3124374766@siswa.emolearn.id` | `Siswa#4766` |
| 12 | `0137929617` | Embun Citra Melody | `0137929617@siswa.emolearn.id` | `Siswa#9617` |
| 13 | `0122297130` | Ica Cynthia Apsari | `0122297130@siswa.emolearn.id` | `Siswa#7130` |
| 14 | `0122369216` | Khairul Falah Gilbran | `0122369216@siswa.emolearn.id` | `Siswa#9216` |
| 15 | `3128175075` | Khusnul Laila Ramadhani | `3128175075@siswa.emolearn.id` | `Siswa#5075` |
| 16 | `3121438018` | Mike Putri Narita | `3121438018@siswa.emolearn.id` | `Siswa#8018` |
| 17 | `3122833188` | Muhammad Fakhri Hafizhudin | `3122833188@siswa.emolearn.id` | `Siswa#3188` |
| 18 | `0128402714` | Muhammad Hanif Saputra | `0128402714@siswa.emolearn.id` | `Siswa#2714` |
| 19 | `0122845230` | Muhammad Kanza Gholiy Ar Royan | `0122845230@siswa.emolearn.id` | `Siswa#5230` |
| 20 | `0121122851` | Muhammad Ozan Alvian Pratama | `0121122851@siswa.emolearn.id` | `Siswa#2851` |
| 21 | `3127803027` | Muhammad Zaidan Ariahata | `3127803027@siswa.emolearn.id` | `Siswa#3027` |
| 22 | `3123631990` | Nabila Afiqah Ramadhani | `3123631990@siswa.emolearn.id` | `Siswa#1990` |
| 23 | `3128493568` | Nurul Rona Budi Lestari | `3128493568@siswa.emolearn.id` | `Siswa#3568` |
| 24 | `0122651480` | Qowiyyu Nurazizah | `0122651480@siswa.emolearn.id` | `Siswa#1480` |
| 25 | `3110873215` | Rama Satriani | `3110873215@siswa.emolearn.id` | `Siswa#3215` |
| 26 | `0127816908` | Rassya Putra Firdaus | `0127816908@siswa.emolearn.id` | `Siswa#6908` |
| 27 | `3123268177` | Revy Cahya Nirmala | `3123268177@siswa.emolearn.id` | `Siswa#8177` |
| 28 | `0128004950` | Reyhan Mochammad Aditya | `0128004950@siswa.emolearn.id` | `Siswa#4950` |
| 29 | `0123006074` | Riski Bagus Nurdiansyah | `0123006074@siswa.emolearn.id` | `Siswa#6074` |
| 30 | `0127159005` | Satria Bagaskara | `0127159005@siswa.emolearn.id` | `Siswa#9005` |
| 31 | `3128054421` | Slamet Bagus Anugrah | `3128054421@siswa.emolearn.id` | `Siswa#4421` |
| 32 | `3121574313` | Zulfaa Meetha Salsabilla | `3121574313@siswa.emolearn.id` | `Siswa#4313` |

---

## 5. Ringkasan Akun Admin & Guru Pengampu

| Peran | Nama Akun | Email (Username) | Password Awal |
|---|---|---|---|
| **Admin / Peneliti** | Koordinator Riset EmoLearn | `admin@emolearn.id` | `EmoLearnAdmin#2026` |
| **Guru Pengampu** | Budi Santoso, S.Pd. | `guru@emolearn.id` | `EmoLearnGuru#2026` |
