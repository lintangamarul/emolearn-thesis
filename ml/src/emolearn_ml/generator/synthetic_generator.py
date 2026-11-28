"""Engine Generator Dataset Sintetis Berbasis Tata Bahasa (v2 - Multitask & XAI Ready).

Perbaikan Komprehensif terhadap Temuan Audit (D1-D7 & Q16):
- D1 & MTL: Menambahkan kolom eksplisit `label_sentiment` (Positif, Netral, Negatif)
  serta klausa lintas-kelas (shared clauses dalam kutub sentimen yang sama) agar
  pengujian Multitask IndoBERT-CNN (Sentimen + Emosi) vs Single-Task lebih realistis.
- D4: Memperbaiki konstruksi kalimat formal (menghapus "Hal tersebut <klausa tak gramatikal>")
  dan mengganti kalimat penutup kelas Netral yang artifisial dengan refleksi siswa yang wajar.
- D5: Menggunakan regex word-boundary (\bgak\b, \bnggak\b, dll.) sehingga 0 kata rusak
  (tidak ada lagi `atidak`, `ngtidak`, atau `pentidaksesan`).
- D6: Meningkatkan proporsi persona `singkat` dan `santai` agar lebih mencerminkan gaya
  bahasa refleksi siswa SMP pada interaksi pembelajaran digital.
- D7: Menyimpan metadata ID klausa (`anchor_id`, `experience_id`, `impact_id`, `followup_id`,
  `pattern`) untuk audit keterlacakan dan menulis ke `data/synthetic/v2/` serta `dataset_organik/`.
"""

import csv
import random
import re
import uuid
from pathlib import Path

random.seed(42)

BASE_DIR = Path(__file__).resolve().parent
ORGANIC_DIR = BASE_DIR / "dataset_organik"
V2_DIR = BASE_DIR / "data" / "synthetic" / "v2"
ORGANIC_DIR.mkdir(parents=True, exist_ok=True)
V2_DIR.mkdir(parents=True, exist_ok=True)

TARGET_PER_CLASS = 2000

EMOTION_TO_SENTIMENT = {
    "Senang": "Positif",
    "Antusias": "Positif",
    "Netral": "Netral",
    "Bingung": "Negatif",
    "Bosan": "Negatif",
    "Frustrasi": "Negatif",
}

# ==============================================================================
# DISCOURSE ANCHORS (Konteks waktu/aktivitas interaksi pembelajaran digital)
# ==============================================================================
ANCHORS = [
    "pas ngerjain kuis online tadi",
    "waktu nyimak penjelasan guru di video materi",
    "setelah baca modul rangkuman di LMS",
    "pas masuk ke latihan soal mandiri",
    "tadi waktu diskusi kelompok daring",
    "waktu coba simulasi praktikum virtual",
    "setelah beres ngerjain tugas proyek digital",
    "pas ngebuka materi presentasi di slide",
    "tadi pagi waktu sesi pembelajaran daring",
    "waktu ngerjain lembar kerja interaktif",
    "pas nyimak pembahasan materi di aplikasi",
    "selama sesi belajar mandiri lewat e-learning",
    "waktu ngerjain evaluasi pemahaman bab ini",
    "pas giliran tugas latihan interaktif",
    "saat menyimak pemaparan materi dari modul",
    "setelah menyelesaikan rangkaian aktivitas belajar hari ini",
]

# ==============================================================================
# INTI PENGALAMAN (EXPERIENCE CLAUSE) PER DIMENSI INTERAKSI & PER KELAS EMOSI
# ==============================================================================
EXPERIENCES = {
    "Bingung": {
        "konten_materi": [
            "alur penjelasannya terlalu cepet dan loncat-loncat",
            "banyak istilah asing yang belum pernah dijelaskan sebelumnya",
            "contoh soalnya beda jauh tingkat kesulitannya sama teori yang dijabarkan",
            "ada dua langkah rumus yang saling bertolak belakang",
            "penjelasan materinya agak muter-muter dan kurang to the point",
            "konsep dasarnya belum tuntas tapi guru langsung pindah ke materi lanjutan",
            "pembahasan di video kurang mendalam dan cuma nyentuh kulitnya doang",
            "langkah penyelesaian di contoh beda sama yang ada di catatan modul",
        ],
        "antarmuka_ui": [
            "tata letak menu materi di aplikasinya agak membingungkan",
            "tombol navigasi kembali sama lanjut terlalu mepet posisinya",
            "tampilan tulisan modulnya numpuk dan kurang jelas susunannya",
            "peta konsep di layar terlalu ruwet banyak garis panah yang gak beraturan",
            "instruksi di layar kuis posisinya gak jelas dan ketutupan banner",
        ],
        "sistem_teknis": [
            "audio di video penjelasan tadi kurang jernih dan agak berdengung",
            "notifikasi status pengerjaan tugas cuma muncul kode angka tanpa keterangan",
            "pas klik link lampiran modul malah kebuka halaman yang beda",
        ],
        "metode_interaksi": [
            "petunjuk pengerjaan di lembar kerja kurang spesifik",
            "pembagian tugas di kelompok daring kemarin agak ambigu",
            "ada dua opsi jawaban kuis yang redaksinya hampir sama persis tanpa pembahasan",
            "instruksi latihan mandirinya kurang runtut alurnya",
        ],
    },
    "Bosan": {
        "konten_materi": [
            "isinya cuma ceramah satu arah tanpa ada interaksi sama sekali",
            "slide presentasinya penuh teks panjang tanpa ada gambar atau ilustrasi pendukung",
            "materinya terlalu banyak hafalan teori yang diulang-ulang dari minggu lalu",
            "durasi penjelasannya kepanjangan dan intonasinya datar banget",
            "materinya terlalu teoritis dan gak ada contoh kasus nyata yang menarik",
            "penyampaian materi terasa kaku kayak cuma membaca buku cetak ke layar",
        ],
        "antarmuka_ui": [
            "desain modulnya kaku dan serba monokrom tanpa warna yang segar",
            "format tampilan materinya gitu-gitu terus dari bab pertama",
            "tampilan layarnya polos banget cuma latar putih dan tulisan hitam rapat",
        ],
        "sistem_teknis": [
            "durasi rekaman materinya terlalu panjang hampir satu jam tanpa jeda interaktif",
            "hanya disuruh menyimak rekaman suara yang monoton tanpa video pendukung",
        ],
        "metode_interaksi": [
            "metode belajarnya monoton dari minggu ke minggu cuma baca PDF lalu kuis pilihan ganda",
            "gak ada sesi tanya jawab atau kuis seru sama sekali hari ini",
            "suasana belajarnya sepi banget cuma ngerjain tugas mandiri berjam-jam di depan layar",
            "format tugasnya repetitif banget persis kayak pertemuan kemarin",
        ],
    },
    "Frustrasi": {
        "konten_materi": [
            "soal evaluasinya luar biasa rumit dan gak sesuai sama kisi-kisi modul",
            "udah nyoba ngerjain berkali-kali pakai rumus catatan tetep gak ketemu jawabannya",
            "tingkat kesulitan tugasnya melonjak drastis tanpa ada latihan penunjang",
            "soal latihannya banyak jebakan rumus yang belum pernah diajarin sama sekali",
        ],
        "antarmuka_ui": [
            "tampilan webnya gak responsif di ponsel dan tombol kirimnya ketutupan keyboard",
            "ukuran tombol navigasi di aplikasi kecil banget dan gampang salah pencet",
            "font modul kekecilan dan kontras warnanya buram bikin mata cepat sakit",
        ],
        "sistem_teknis": [
            "pas mau kirim jawaban mendadak aplikasinya force close dan drafnya hilang",
            "koneksi webnya loading muter-muter terus pas batas waktu submit udah mepet",
            "server LMS sering down pas jam pelajaran padahal tugas numpuk",
            "sistem kuis tiba-tiba logout sendiri pas ujian masih berjalan",
            "upload berkas tugas gagal terus dibilang format tidak valid padahal sudah PDF",
        ],
        "metode_interaksi": [
            "alokasi waktu kuis dua puluh soal hitungan cuma dikasih lima belas menit",
            "sistem kuis langsung mengunci pilihan jawaban tanpa konfirmasi lagi",
            "tugas online hari ini terlalu numpuk bersamaan dengan deadline yang mepet",
        ],
    },
    "Senang": {
        "konten_materi": [
            "penjelasannya runtut dari konsep paling mendasar sampai contoh nyata",
            "tiap ada bagian sulit guru langsung ngasih analogi yang gampang dicerna",
            "materinya sangat aplikatif dan relate dengan kehidupan sehari-hari",
            "penjelasan di modul rangkumannya padat, jelas, dan gak bertele-tele",
            "alhamdulillah materinya gampang diserap dan langsung nyantol di ingatan",
        ],
        "antarmuka_ui": [
            "tampilan media belajarnya bersih, rapi, dan nyaman di mata",
            "animasi visualnya ngebantu banget ngebayangin konsep yang abstrak",
            "navigasi aplikasinya gampang banget dipahami bahkan buat pengguna baru",
            "desain grafis di slide materinya estetik dan enak dilihat",
        ],
        "sistem_teknis": [
            "aplikasi dan videonya lancar banget tanpa ada kendala loading sama sekali",
            "kualitas audio dan video sangat jernih mempermudah proses menyimak",
            "fitur penyimpanan otomatis di web bekerja dengan sangat baik",
        ],
        "metode_interaksi": [
            "soal latihannya bertahap dari yang mudah ke menantang jadi gak bikin kaget",
            "pembahasan kuisnya instan dan langsung ngasih tahu letak kesalahan saya",
            "suasana kelas daring hari ini interaktif, santai, dan hidup",
            "feedback dari guru di kolom komentar sangat jelas dan membangun",
        ],
    },
    "Antusias": {
        "konten_materi": [
            "materinya membuka wawasan baru yang bikin penasaran pengen belajar lebih banyak",
            "topik studi kasusnya keren dan kekinian banget buat dibahas",
            "banyak fakta menarik yang bikin saya makin tertarik mendalami bidang ini",
            "pembahasannya memicu rasa ingin tahu buat cari referensi tambahan sendiri",
        ],
        "antarmuka_ui": [
            "fitur simulasi praktikumnya keren banget bisa utak-atik parameter sendiri",
            "desain gamifikasinya ada lencana dan level pencapaian yang bikin tertantang",
            "visual 3D interaktifnya bikin eksplorasi materi jadi jauh lebih seru",
        ],
        "sistem_teknis": [
            "fitur interaktifnya sangat responsif bikin ketagihan buat coba skenario lain",
            "transisi antar menu materi sangat mulus dan mendukung eksplorasi cepat",
        ],
        "metode_interaksi": [
            "kuis interaktif dengan sistem skor langsung tadi seru dan bikin nagih",
            "tantangan studi kasus kelompok tadi bikin semua orang aktif berdiskusi",
            "seru parah adu cepat jawab kuis bareng temen sekelas di sesi akhir",
            "format belajarnya berasa kayak tantangan game edukasi yang menantang",
        ],
    },
    "Netral": {
        "konten_materi": [
            "materi hari ini membahas tinjauan bab tiga dan ringkasan teori pendukung",
            "pembahasan berfokus pada penyelesaian lima butir soal pilihan ganda",
            "isi modul mencakup definisi konsep, bagan alur, dan glosarium istilah",
            "pemaparan materi berlangsung sesuai pokok bahasan pada silabus",
            "topik yang dipelajari hari ini melanjutkan materi dasar dari pertemuan sebelumnya",
        ],
        "antarmuka_ui": [
            "tampilan modul berupa halaman teks digital dalam format berkas PDF",
            "aplikasi memiliki menu navigasi standar seperti daftar isi dan tombol unduh",
            "tata letak halaman tersusun dengan latar belakang putih dan teks hitam standar",
            "halaman materi menampilkan teks bacaan beserta beberapa tabel ringkasan",
        ],
        "sistem_teknis": [
            "sesi pembelajaran diakses melalui tautan e-learning sekolah pada jam pelajaran",
            "durasi video pemaparan materi berlangsung sekitar dua puluh menit",
            "seluruh dokumen ajar sudah diunduh dan tersimpan di memori perangkat",
            "kuis online terdiri dari sepuluh pertanyaan dengan batas waktu standar",
        ],
        "metode_interaksi": [
            "pembelajaran berlangsung secara asinkron dengan membaca modul mandiri",
            "kegiatan pembelajaran diisi dengan pemaparan materi dilanjutkan tugas individu",
            "tugas dikumpulkan melalui portal pengumpulan tugas sebelum pukul lima sore",
            "sesi pertemuan hari ini diikuti dari awal hingga akhir sesuai jadwal kelas",
        ],
    },
}

# ==============================================================================
# DAMPAK EMOSIONAL (IMPACT CLAUSE) SPESIFIK PER KELAS & LINTAS KELAS (SHARED)
# ==============================================================================
IMPACTS = {
    "Bingung": [
        "jadinya saya masih belum paham konsep intinya dapet dari mana",
        "masih ragu apakah langkah penyelesaian saya udah bener atau belum",
        "bikin saya pusing dan bingung harus mulai ngerjain dari bagian mana",
        "jujur saya kurang nangkep materi pertemuan hari ini",
        "masih rancu bedain penerapannya di soal latihan",
        "saya jadi gak yakin sama jawaban tugas yang udah dikumpul",
        "bikin mikir lama karena alur pembahasannya belum jelas di kepala",
    ],
    "Bosan": [
        "bener-bener bikin ngantuk dan susah fokus sampai sesi selesai",
        "rasanya jenuh banget dan pengen cepet-cepet udahan",
        "lama-lama capek mata dan males buat nyimak lebih lanjut",
        "jadinya saya kurang bersemangat mengikuti pembelajaran tadi",
        "kurang seru kalau cuma disimak satu arah kayak gini",
        "fokus belajar saya buyar karena pembawaannya datar banget",
        "rasanya suntuk natap layar dengan aktivitas yang monoton",
    ],
    "Frustrasi": [
        "bener-bener bikin emosi dan panik pas ngerjainnya",
        "kesel banget rasanya pengen nyerah aja",
        "stres parah ngerjain tugasnya dari tadi gak selesai-selesai",
        "kecewa banget sama sistem aplikasinya yang sering bermasalah",
        "rasanya putus asa nilaiku jadi jeblok gara-gara eror sistem",
        "capek hati ngerjain tugas kalau kendala teknisnya gak kunjung kelar",
        "bikin emosi memuncak pas deadline udah di depan mata",
    ],
    "Senang": [
        "akhirnya saya bisa paham materi yang sebelumnya selalu bikin bingung",
        "seneng banget bisa nyelesain semua latihan dengan lancar hari ini",
        "belajar mandiri jadi terasa memuaskan dan nggak bikin tertekan",
        "mood belajar saya hari ini jadi bagus banget",
        "lega banget nilaiku memuaskan dan materinya beneran nempel di otak",
        "merasa puas dengan proses dan hasil belajar pada pertemuan ini",
        "senang sekali karena proses belajarnya sangat nyaman dan jelas",
    ],
    "Antusias": [
        "bener-bener membakar semangat belajar buat sesi berikutnya",
        "pengen langsung nyoba latihan soal di tingkat yang lebih menantang",
        "semoga pertemuan besok tetep pakai media interaktif kayak gini lagi",
        "excited banget dan ketagihan belajar topik ini lebih dalam",
        "gaspol pengen dapet skor lebih tinggi lagi di kuis mendatang",
        "gak sabar pengen nunggu jadwal pelajaran berikutnya minggu depan",
        "termotivasi banget buat terus belajar mandiri di rumah",
    ],
    "Netral": [
        "seluruh rangkaian kegiatan pembelajaran telah diikuti sampai selesai",
        "kegiatan belajar berjalan biasa sesuai jadwal pelajaran hari ini",
        "materi dan instruksi tugas sudah saya baca sesuai arahan guru",
        "tidak ada hal khusus yang mengganggu selama pengaksesan materi tadi",
        "saya mengikuti alur belajar seperti pertemuan-pertemuan sebelumnya",
        "pengerjaan latihan dilakukan secara normal mengikuti petunjuk yang ada",
    ],
}

# Klausa dampak bersama (shared within sentiment) agar ada irisan fitur antar kelas
# pada kutub sentimen yang sama (mendukung evaluasi Multitask Learning)
SHARED_IMPACTS_BY_SENTIMENT = {
    "Negatif": [
        "rasanya sesi belajar hari ini kurang maksimal buat saya",
        "jadi agak keteteran pas ngikutin kegiatan belajar tadi",
        "pengalaman belajar hari ini cukup menguras energi saya",
    ],
    "Positif": [
        "sesi belajar kali ini memberikan pengalaman positif buat saya",
        "saya merasa terbantu dengan cara belajar digital hari ini",
        "kegiatan belajar tadi terasa seru dan menyenangkan untuk diikuti",
    ],
    "Netral": [
        "secara umum sesi belajar hari ini berjalan sebagaimana biasanya",
    ],
}

# ==============================================================================
# SARAN / TINDAK LANJUT (FOLLOW-UPS) — Tanpa artefak kaku pada kelas Netral (D4)
# ==============================================================================
FOLLOW_UPS = {
    "Bingung": [
        "Mohon di pertemuan depan bagian ini bisa dijelaskan ulang dengan contoh yang lebih pelan.",
        "Perlu ada video pembahasan tambahan biar kami lebih kebayang langkahnya.",
        "Semoga modul berikutnya dilengkapi petunjuk pengerjaan yang lebih detail.",
        "Kira-kira ada referensi latihan soal lain yang pembahasannya lebih runtut?",
    ],
    "Bosan": [
        "Saran saya durasi videonya dipadatkan dan diselingi kuis interaktif.",
        "Mungkin slide materinya bisa ditambah ilustrasi visual biar gak ngantuk.",
        "Akan lebih seru kalau ada sesi diskusi kelompok daripada cuma ceramah satu arah.",
        "Semoga pertemuan berikutnya ada variasi permainan edukasi biar gak monoton.",
    ],
    "Frustrasi": [
        "Tolong server aplikasinya diperbaiki agar tidak sering error saat pengumpulan.",
        "Mohon alokasi waktu kuis disesuaikan dengan tingkat kerumitan soal.",
        "Semoga ada kompensasi waktu atau perbaikan teknis untuk siswa yang terdampak eror.",
        "Sistem penyimpanan draf otomatis sangat mendesak untuk ditambahkan.",
    ],
    "Senang": [
        "Pertahankan cara penyampaian seperti ini ya pak/bu, sangat membantu kami.",
        "Media pembelajaran kali ini patut diacungi jempol karena sangat efektif.",
        "Terima kasih atas penjelasan yang sangat runtut dan menyenangkan hari ini.",
        "Metode seperti ini membuat materi sulit jadi terasa jauh lebih ringan.",
    ],
    "Antusias": [
        "Besok adain kuis interaktif dengan tantangan lebih banyak lagi ya pak/bu!",
        "Saya siap ikut sesi berikutnya dan ingin mencoba fitur praktikum yang baru.",
        "Format gamifikasi seperti ini wajib dilanjutkan untuk bab-bab selanjutnya.",
        "Sangat menantikan topik bahasan baru di pertemuan minggu depan.",
    ],
    "Netral": [
        "Untuk pertemuan berikutnya saya siap mengikuti materi lanjutan sesuai jadwal.",
        "Sejauh ini alur materi dan penugasan sudah cukup jelas untuk diikuti.",
        "Saya sudah mencatat poin-poin materi hari ini untuk dipelajari kembali.",
        "Minggu depan kita tinggal melanjutkan ke subbab berikutnya sesuai rencana.",
    ],
}

ASPECTS = ["konten_materi", "antarmuka_ui", "sistem_teknis", "metode_interaksi"]

FORMAL_WORD_MAP = [
    (r"\bpas\b", "saat"),
    (r"\btadi\b", ""),
    (r"\bcepet\b", "cepat"),
    (r"\bgak\b", "tidak"),
    (r"\bnggak\b", "tidak"),
    (r"\bga\b", "tidak"),
    (r"\bbgt\b", "sangat"),
    (r"\bbanget\b", "sekali"),
    (r"\bbikin\b", "membuat"),
    (r"\bpusing\b", "mengalami kesulitan"),
    (r"\budah\b", "sudah"),
    (r"\bngerjain\b", "mengerjakan"),
    (r"\bngebuka\b", "membuka"),
    (r"\bnyimak\b", "menyimak"),
    (r"\bngasih\b", "memberikan"),
    (r"\bgampang\b", "mudah"),
    (r"\btemen\b", "teman"),
]


def to_formal_text(text: str) -> str:
    """Mengubah kata kasual menjadi baku menggunakan regex word-boundary (Solusi D5)."""
    out = text
    for pattern, repl in FORMAL_WORD_MAP:
        out = re.sub(pattern, repl, out, flags=re.IGNORECASE)
    return " ".join(out.split()).strip()


def generate_sample(label: str) -> dict:
    sentiment = EMOTION_TO_SENTIMENT[label]
    aspect = random.choice(ASPECTS)

    anchor_idx = random.randrange(len(ANCHORS))
    anchor = ANCHORS[anchor_idx]

    exp_list = EXPERIENCES[label][aspect]
    exp_idx = random.randrange(len(exp_list))
    exp = exp_list[exp_idx]

    # 18% peluang menggunakan klausa dampak lintas-kelas dalam sentimen yang sama
    if random.random() < 0.18 and SHARED_IMPACTS_BY_SENTIMENT.get(sentiment):
        shared_list = SHARED_IMPACTS_BY_SENTIMENT[sentiment]
        imp_idx = random.randrange(len(shared_list))
        impact = shared_list[imp_idx]
        impact_id = f"shared_{sentiment[:3].lower()}_{imp_idx}"
    else:
        imp_list = IMPACTS[label]
        imp_idx = random.randrange(len(imp_list))
        impact = imp_list[imp_idx]
        impact_id = f"{label[:3].lower()}_imp_{imp_idx}"

    fol_list = FOLLOW_UPS[label]
    fol_idx = random.randrange(len(fol_list))
    follow = fol_list[fol_idx]

    # Distribusi pola yang lebih seimbang untuk siswa SMP (meningkatkan 'singkat' & 'santai')
    pattern = random.choices([1, 2, 3, 4, 5], weights=[28, 22, 20, 15, 15], k=1)[0]

    if pattern == 1:
        # Pola Kasual Santai (1 kalimat): Anchor, Experience, Impact
        text = f"{anchor}, {exp}, {impact}."
        persona = "santai"
    elif pattern == 2:
        # Pola Elaboratif (3 kalimat): Anchor. Experience, Impact. Follow-up
        text = f"{anchor.capitalize()}. {exp.capitalize()}, {impact}. {follow}"
        persona = "elaborasi"
    elif pattern == 3:
        # Pola To-The-Point Singkat (1 kalimat): Experience, Impact
        text = f"{exp.capitalize()}, {impact}."
        persona = "singkat"
    elif pattern == 4:
        # Pola Formal Reflektif yang gramatikal (perbaikan D4 & D5)
        formal_anchor = to_formal_text(anchor)
        formal_exp = to_formal_text(exp)
        formal_impact = to_formal_text(impact)
        formal_follow = to_formal_text(follow)
        connector = random.choice(["Oleh karena itu,", "Akibatnya,", "Dalam sesi tersebut,"])
        text = f"Berdasarkan refleksi saya {formal_anchor}, {formal_exp}. {connector} {formal_impact}. {formal_follow}"
        persona = "formal"
    else:
        # Pola Dampak di Depan (2 kalimat): Impact pas Anchor, Experience. Follow-up
        text = f"{impact.capitalize()} {anchor}, {exp}. {follow}"
        persona = "elaborasi"

    text = " ".join(text.split()).strip()
    words = text.split()
    word_count = len(words)
    sentence_count = len([s for s in text.replace("!", ".").replace("?", ".").split(".") if s.strip()])

    return {
        "id": str(uuid.uuid4())[:8],
        "text": text,
        "label": label,
        "label_sentiment": sentiment,
        "source": "synthetic_grammar_v2",
        "aspect": aspect,
        "persona": persona,
        "word_count": word_count,
        "sentence_count": sentence_count,
        "anchor_id": f"anc_{anchor_idx}",
        "experience_id": f"{label[:3].lower()}_{aspect[:3]}_{exp_idx}",
        "impact_id": impact_id,
        "followup_id": f"{label[:3].lower()}_fol_{fol_idx}",
        "pattern": pattern,
    }


def main():
    all_records = []
    legacy_fieldnames = [
        "id",
        "text",
        "label",
        "source",
        "aspect",
        "persona",
        "word_count",
        "sentence_count",
    ]
    v2_fieldnames = [
        "id",
        "text",
        "label",
        "label_sentiment",
        "source",
        "aspect",
        "persona",
        "word_count",
        "sentence_count",
        "anchor_id",
        "experience_id",
        "impact_id",
        "followup_id",
        "pattern",
    ]

    for label in EXPERIENCES.keys():
        class_records = []
        seen_texts = set()

        while len(class_records) < TARGET_PER_CLASS:
            row = generate_sample(label)
            if row["text"] in seen_texts:
                continue
            seen_texts.add(row["text"])
            class_records.append(row)
            all_records.append(row)

        # 1. Simpan ke data/synthetic/v2/ dengan skema lengkap (Multitask + Audit IDs)
        v2_class_file = V2_DIR / f"{label}_Synthetic_v2.csv"
        with open(v2_class_file, mode="w", encoding="utf-8", newline="") as f:
            writer = csv.DictWriter(f, fieldnames=v2_fieldnames)
            writer.writeheader()
            writer.writerows(class_records)

        # 2. Perbarui dataset_organik/ agar bebas bug kata rusak (kompatibel skema awal + v2)
        organic_class_file = ORGANIC_DIR / f"{label}_Organic.csv"
        with open(organic_class_file, mode="w", encoding="utf-8", newline="") as f:
            writer = csv.DictWriter(f, fieldnames=legacy_fieldnames, extrasaction="ignore")
            writer.writeheader()
            writer.writerows(class_records)

        print(f"Berhasil: {len(class_records)} sampel v2 untuk [{label} / {EMOTION_TO_SENTIMENT[label]}]")

    random.shuffle(all_records)

    v2_all_file = V2_DIR / "Dataset_Refleksi_Siswa_v2.csv"
    with open(v2_all_file, mode="w", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(f, fieldnames=v2_fieldnames)
        writer.writeheader()
        writer.writerows(all_records)

    clean_all_file = ORGANIC_DIR / "Dataset_Refleksi_Siswa_Clean.csv"
    with open(clean_all_file, mode="w", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(f, fieldnames=legacy_fieldnames, extrasaction="ignore")
        writer.writeheader()
        writer.writerows(all_records)

    print(f"\n[SELESAI] Total {len(all_records)} baris dataset refleksi v2 tersimpan di:")
    print(f" - {v2_all_file}")
    print(f" - {clean_all_file}")


if __name__ == "__main__":
    main()
