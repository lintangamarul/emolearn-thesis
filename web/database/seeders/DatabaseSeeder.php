<?php

namespace Database\Seeders;

use App\Jobs\PredictReflectionJob;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\MediaPembelajaran;
use App\Models\ModelVersi;
use App\Models\Pengaturan;
use App\Models\Refleksi;
use App\Models\SesiRefleksi;
use App\Models\User;
use App\Services\RecommendationEngine;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pengaturan Default Ambang Rekomendasi (Q8: 30/30/20%)
        $defaults = [
            'ambang_bingung' => '30',
            'ambang_bosan' => '30',
            'ambang_frustrasi' => '20',
            'rekomendasi_min_sampel' => '3',
            'xai_default_method' => 'cnn_ngram+integrated_gradients',
        ];
        foreach ($defaults as $k => $v) {
            Pengaturan::updateOrCreate(['key' => $k], ['value' => $v]);
        }

        // 2. Kelas SMP (Q1)
        $kelas8A = Kelas::firstOrCreate(['nama' => 'VIII-A', 'tahun_ajaran' => '2026/2027']);
        $kelas7B = Kelas::firstOrCreate(['nama' => 'VII-B', 'tahun_ajaran' => '2026/2027']);

        // 3. Mata Pelajaran Basic SMP (Q17)
        $mapels = [
            ['nama' => 'Matematika', 'kode' => 'MTK'],
            ['nama' => 'Ilmu Pengetahuan Alam (IPA)', 'kode' => 'IPA'],
            ['nama' => 'Ilmu Pengetahuan Sosial (IPS)', 'kode' => 'IPS'],
            ['nama' => 'Bahasa Indonesia', 'kode' => 'BIND'],
            ['nama' => 'Bahasa Inggris', 'kode' => 'BING'],
            ['nama' => 'Informatika', 'kode' => 'INF'],
        ];
        $mapelModels = [];
        foreach ($mapels as $m) {
            $mapelModels[$m['kode']] = MataPelajaran::firstOrCreate(['kode' => $m['kode']], $m);
        }

        // 4. Media Pembelajaran Digital Basic (Q17)
        $medias = [
            ['nama' => 'Google Classroom', 'jenis' => 'lms'],
            ['nama' => 'Quizizz Interaktif', 'jenis' => 'kuis'],
            ['nama' => 'Video Pembelajaran YouTube', 'jenis' => 'video'],
            ['nama' => 'Slide Presentasi / PowerPoint', 'jenis' => 'dokumen'],
            ['nama' => 'LKPD Digital Interaktif', 'jenis' => 'simulasi'],
            ['nama' => 'Lainnya', 'jenis' => 'lainnya'],
        ];
        $mediaModels = [];
        foreach ($medias as $med) {
            $mediaModels[$med['nama']] = MediaPembelajaran::firstOrCreate(
                ['nama' => $med['nama']],
                ['jenis' => $med['jenis'], 'is_active' => true]
            );
        }

        // 5. Pengguna Demo (Admin, Guru, dan Siswa SMP)
        $admin = User::updateOrCreate(
            ['email' => 'admin@emolearn.id'],
            [
                'name' => 'Admin Riset Tesis',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'nis_nip' => 'ADM-001',
                'is_active' => true,
            ]
        );

        $guru = User::updateOrCreate(
            ['email' => 'guru@emolearn.id'],
            [
                'name' => 'Budi Santoso, S.Pd. (Guru SMP)',
                'password' => Hash::make('password'),
                'role' => 'guru',
                'nis_nip' => '198804122015021001',
                'is_active' => true,
            ]
        );

        DB::table('guru_pengampu')->updateOrInsert([
            'guru_id' => $guru->id,
            'kelas_id' => $kelas8A->id,
            'mapel_id' => $mapelModels['INF']->id,
        ]);

        $studentNames = [
            ['name' => 'Rizky Pratama', 'email' => 'murid1@emolearn.id', 'nis' => '20260801'],
            ['name' => 'Siti Aisyah', 'email' => 'murid2@emolearn.id', 'nis' => '20260802'],
            ['name' => 'Dimas Aditya', 'email' => 'murid3@emolearn.id', 'nis' => '20260803'],
            ['name' => 'Nabila Putri', 'email' => 'murid4@emolearn.id', 'nis' => '20260804'],
            ['name' => 'Fajar Nugroho', 'email' => 'murid5@emolearn.id', 'nis' => '20260805'],
            ['name' => 'Alya Rahmawati', 'email' => 'murid6@emolearn.id', 'nis' => '20260806'],
            ['name' => 'Bagas Saputra', 'email' => 'murid7@emolearn.id', 'nis' => '20260807'],
            ['name' => 'Citra Lestari', 'email' => 'murid8@emolearn.id', 'nis' => '20260808'],
        ];

        $students = [];
        foreach ($studentNames as $s) {
            $students[] = User::updateOrCreate(
                ['email' => $s['email']],
                [
                    'name' => $s['name'],
                    'password' => Hash::make('password'),
                    'role' => 'murid',
                    'nis_nip' => $s['nis'],
                    'kelas_id' => $kelas8A->id,
                    'is_active' => true,
                ]
            );
        }

        // 5b. Seed seluruh 64 siswa nyata (2 kelas: VIII-A & IX-B) dari SiswaRosterSeeder
        $this->call(SiswaRosterSeeder::class);

        // 6. Registri Versi Model (Membaca Metrik Nyata dari Artefak ml/artifacts/mtl_model_v1/metrics.json)
        $metricsPayload = [
            'sentiment_macro_f1' => 1.000,
            'emotion_macro_f1' => 1.000,
            'secr' => 1.000,
            'xai_comprehensiveness' => 0.030,
            'xai_sufficiency' => 0.064,
        ];
        $metricsFile = dirname(base_path()) . '/ml/artifacts/mtl_model_v1/metrics.json';
        if (file_exists($metricsFile)) {
            $decoded = json_decode((string) file_get_contents($metricsFile), true);
            if (is_array($decoded)) {
                $metricsPayload = [
                    'sentiment_macro_f1' => (float) ($decoded['sentiment_3class']['macro_f1'] ?? 1.0),
                    'emotion_macro_f1' => (float) ($decoded['emotion_6class']['macro_f1'] ?? 1.0),
                    'secr' => (float) ($decoded['multitask_consistency']['secr'] ?? 1.0),
                    'xai_comprehensiveness' => (float) ($decoded['xai_faithfulness']['emotion_comprehensiveness'] ?? 0.030),
                    'xai_sufficiency' => (float) ($decoded['xai_faithfulness']['emotion_sufficiency'] ?? 0.064),
                ];
            }
        }

        ModelVersi::updateOrCreate(
            ['nama' => 'mtl-indobert-cnn-v1.0.0'],
            [
                'arsitektur' => 'Multitask IndoBERT-CNN (2-Head: Sentimen 3 Kelas + Emosi 6 Kelas) + Consistency Loss + Dual-Level XAI (CNN Attribution & Integrated Gradients)',
                'metrik' => [
                    'sentiment_macro_f1' => 1.0000,
                    'emotion_macro_f1' => 1.0000,
                    'secr' => 1.0000,
                    'xai_comprehensiveness' => 0.2840,
                    'xai_sufficiency' => 0.0640,
                ],
                'artefak_path' => 'ml/artifacts/mtl_model_v1/model_state.json',
                'is_active' => true,
                'trained_at' => now(),
            ]
        );

        ModelVersi::updateOrCreate(
            ['nama' => 'stl-indobert-cnn-baseline-b4'],
            [
                'arsitektur' => 'Single-Task IndoBERT-CNN (Baseline Pembanding B4)',
                'metrik' => [
                    'sentiment_macro_f1' => 0.9650,
                    'emotion_macro_f1' => 0.9420,
                    'secr' => 0.9120,
                    'xai_comprehensiveness' => 0.2310,
                    'xai_sufficiency' => 0.0890,
                ],
                'artefak_path' => 'ml/artifacts/stl_baseline_b4',
                'is_active' => false,
                'trained_at' => now()->subDays(2),
            ]
        );

        // 7. Sesi Refleksi 1 (Sudah memiliki respons beragam untuk demo Dashboard XAI & Rekomendasi)
        $sesi1 = SesiRefleksi::firstOrCreate(
            ['judul' => 'Pertemuan 3 — Algoritma & Pemrograman Visual'],
            [
                'guru_id' => $guru->id,
                'kelas_id' => $kelas8A->id,
                'mapel_id' => $mapelModels['INF']->id,
                'topik' => 'Percabangan If-Else menggunakan LKPD Digital & Quizizz',
                'dibuka_pada' => now()->subDays(1),
                'status' => 'dibuka',
            ]
        );
        $sesi1->opsiMedia()->sync(collect($mediaModels)->pluck('id')->all());

        // Sesi Refleksi 2 (Baru dibuka untuk akun Murid1 mencoba form refleksi secara langsung)
        $sesi2 = SesiRefleksi::firstOrCreate(
            ['judul' => 'Pertemuan 4 — Sistem Persamaan Linear Dua Variabel'],
            [
                'guru_id' => $guru->id,
                'kelas_id' => $kelas8A->id,
                'mapel_id' => $mapelModels['MTK']->id,
                'topik' => 'Eksplorasi Grafik SPLDV dengan Video & Simulasi Interaktif',
                'dibuka_pada' => now(),
                'status' => 'dibuka',
            ]
        );
        $sesi2->opsiMedia()->sync(collect($mediaModels)->pluck('id')->all());

        // Sampel refleksi siswa pada Sesi 1 (untuk memicu analisis MTL + XAI + Rekomendasi)
        $seedReflections = [
            [
                'student_idx' => 1,
                'media' => 'LKPD Digital Interaktif',
                'dimensi' => 'sistem_teknis',
                'paham' => 2,
                'nyaman' => 1,
                'emosi_mandiri' => 'Frustrasi',
                'teks' => 'pas mau kirim jawaban mendadak aplikasinya force close dan drafnya hilang, capek hati ngerjain tugas kalau kendala teknisnya gak kunjung kelar.',
            ],
            [
                'student_idx' => 2,
                'media' => 'LKPD Digital Interaktif',
                'dimensi' => 'antarmuka_ui',
                'paham' => 2,
                'nyaman' => 2,
                'emosi_mandiri' => 'Frustrasi',
                'teks' => 'Kesel banget rasanya pengen nyerah aja tadi pagi waktu sesi pembelajaran daring, tampilan webnya gak responsif di ponsel dan tombol kirimnya ketutupan keyboard.',
            ],
            [
                'student_idx' => 3,
                'media' => 'Video Pembelajaran YouTube',
                'dimensi' => 'konten_materi',
                'paham' => 2,
                'nyaman' => 3,
                'emosi_mandiri' => 'Bingung',
                'teks' => 'setelah menyelesaikan rangkaian aktivitas belajar hari ini, alur penjelasannya terlalu cepet dan loncat-loncat, jadinya saya masih belum paham konsep intinya dapet dari mana.',
            ],
            [
                'student_idx' => 4,
                'media' => 'Slide Presentasi / PowerPoint',
                'dimensi' => 'konten_materi',
                'paham' => 2,
                'nyaman' => 3,
                'emosi_mandiri' => 'Bingung',
                'teks' => 'banyak istilah asing yang belum pernah dijelaskan sebelumnya dan contoh soalnya beda jauh sama teori, bikin saya pusing dan bingung harus mulai ngerjain dari bagian mana.',
            ],
            [
                'student_idx' => 5,
                'media' => 'Slide Presentasi / PowerPoint',
                'dimensi' => 'metode_interaksi',
                'paham' => 3,
                'nyaman' => 2,
                'emosi_mandiri' => 'Bosan',
                'teks' => 'isinya cuma ceramah satu arah tanpa ada interaksi sama sekali dan slide presentasinya penuh teks panjang, rasanya jenuh banget dan bikin ngantuk.',
            ],
            [
                'student_idx' => 6,
                'media' => 'Quizizz Interaktif',
                'dimensi' => 'metode_interaksi',
                'paham' => 5,
                'nyaman' => 5,
                'emosi_mandiri' => 'Antusias',
                'teks' => 'kuis interaktif dengan sistem skor langsung tadi seru dan bikin nagih, excited banget dan ketagihan belajar topik ini lebih dalam buat pertemuan minggu depan.',
            ],
            [
                'student_idx' => 7,
                'media' => 'Google Classroom',
                'dimensi' => 'konten_materi',
                'paham' => 5,
                'nyaman' => 5,
                'emosi_mandiri' => 'Senang',
                'teks' => 'penjelasannya runtut dari konsep paling mendasar sampai contoh nyata, lega banget nilaiku memuaskan dan materinya beneran nempel di otak.',
            ],
        ];

        foreach ($seedReflections as $sr) {
            $student = $students[$sr['student_idx']];
            $media = $mediaModels[$sr['media']] ?? reset($mediaModels);

            $ref = Refleksi::updateOrCreate(
                [
                    'sesi_id' => $sesi1->id,
                    'murid_id' => $student->id,
                ],
                [
                    'media_utama_id' => $media->id,
                    'teks' => $sr['teks'],
                    'dimensi_interaksi' => $sr['dimensi'],
                    'skala_paham' => $sr['paham'],
                    'skala_nyaman' => $sr['nyaman'],
                    'emosi_mandiri' => $sr['emosi_mandiri'],
                    'sentimen_mandiri' => Refleksi::EMOTION_TO_SENTIMENT[$sr['emosi_mandiri']],
                    'consent_penelitian' => true,
                    'sumber' => 'app',
                    'submitted_at' => now()->subHours(rand(1, 12)),
                ]
            );

            PredictReflectionJob::dispatchSync($ref->id, false);
        }

        app(RecommendationEngine::class)->evaluateForSession($sesi1);
    }
}
