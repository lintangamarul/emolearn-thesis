<?php

namespace Tests\Feature;

use App\Models\MediaPembelajaran;
use App\Models\Prediksi;
use App\Models\Refleksi;
use App\Models\SesiRefleksi;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EmoLearnSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_page_and_role_redirection(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Multitask IndoBERT-CNN');

        $guru = User::where('email', 'guru@emolearn.id')->firstOrFail();
        $this->actingAs($guru)
            ->get('/')
            ->assertRedirect(route('guru.dashboard'));
    }

    public function test_murid_can_submit_reflection_and_triggers_multitask_xai_prediction(): void
    {
        $murid = User::where('email', 'murid1@emolearn.id')->firstOrFail();
        $sesi = SesiRefleksi::firstOrFail();
        $media = MediaPembelajaran::firstOrFail();

        $response = $this->actingAs($murid)->post(route('murid.submit', $sesi), [
            'media_utama_id' => $media->id,
            'dimensi_interaksi' => 'sistem_teknis',
            'teks' => 'pas mau kirim jawaban mendadak aplikasinya force close dan drafnya hilang, bikin kesel banget hari ini.',
            'skala_paham' => 2,
            'skala_nyaman' => 1,
            'emosi_mandiri' => 'Frustrasi',
        ]);

        $response->assertRedirect(route('murid.dashboard'));

        $refleksi = Refleksi::where('sesi_id', $sesi->id)
            ->where('murid_id', $murid->id)
            ->firstOrFail();

        $prediksi = Prediksi::where('refleksi_id', $refleksi->id)->firstOrFail();
        $this->assertEquals('Frustrasi', $prediksi->label_emosi);
        $this->assertEquals('Negatif', $prediksi->label_sentimen);
        $this->assertTrue($prediksi->is_consistent);
        $this->assertNotEmpty($prediksi->xai_token_attributions);
        $this->assertNotEmpty($prediksi->frasa_pemicu['emotion'] ?? []);
    }

    public function test_guru_can_view_dashboard_session_xai_and_compare_xai_methods(): void
    {
        $guru = User::where('email', 'guru@emolearn.id')->firstOrFail();
        $sesi = SesiRefleksi::firstOrFail();

        $this->actingAs($guru)
            ->get(route('guru.dashboard'))
            ->assertStatus(200)
            ->assertSee('Konsistensi Multitask (SECR)');

        $this->actingAs($guru)
            ->get(route('guru.sesi.show', $sesi))
            ->assertStatus(200)
            ->assertSee('Inspektor Explainable AI (XAI)');

        $compareRes = $this->actingAs($guru)
            ->postJson(route('guru.xai.compare'), [
                'text' => 'aplikasinya force close dan drafnya hilang bikin capek hati ngerjain tugas',
            ]);

        $compareRes->assertStatus(200)
            ->assertJsonStructure([
                'model_version',
                'sentiment',
                'emotion',
                'consistency',
                'comparison' => [
                    'cnn_ngram',
                    'integrated_gradients',
                    'lime',
                ],
            ]);
    }

    public function test_guru_can_import_google_forms_csv_with_dynamic_mapping(): void
    {
        $guru = User::where('email', 'guru@emolearn.id')->firstOrFail();
        $sesi = SesiRefleksi::firstOrFail();

        $csvContent = "Nama Siswa,Media Belajar,Bagian Interaksi,Ceritakan Refleksi\n"
            . "Andi Wijaya,Quizizz Interaktif,metode_interaksi,\"kuis interaktif dengan sistem skor langsung tadi seru dan bikin nagih, excited banget belajar topik ini\"\n"
            . "Bunga Citra,Video Pembelajaran YouTube,konten_materi,\"alur penjelasannya terlalu cepet dan loncat-loncat, jadinya saya masih belum paham konsep intinya\"\n";

        $processRes = $this->actingAs($guru)->post(route('guru.import.process'), [
            'sesi_id' => $sesi->id,
            'file_name' => 'google_forms_export.csv',
            'raw_csv_base64' => base64_encode($csvContent),
            'map_teks' => 'Ceritakan Refleksi',
            'map_nama_atau_email' => 'Nama Siswa',
            'map_media' => 'Media Belajar',
            'map_dimensi_interaksi' => 'Bagian Interaksi',
        ]);

        $processRes->assertRedirect(route('guru.sesi.show', $sesi));
        $this->assertDatabaseHas('impor_batch', [
            'sesi_id' => $sesi->id,
            'baris_valid' => 2,
        ]);
    }

    public function test_admin_can_access_admin_panel_and_export_anonymized_dataset(): void
    {
        $admin = User::where('email', 'admin@emolearn.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('Registri Versi Model Multitask IndoBERT-CNN');

        $exportRes = $this->actingAs($admin)
            ->get(route('admin.dataset.export'));

        $exportRes->assertStatus(200);
    }

    public function test_murid_workspace_has_no_ai_jargon_and_gives_empathetic_feedback_on_low_comfort(): void
    {
        $murid = User::where('email', 'murid1@emolearn.id')->firstOrFail();
        $sesi = SesiRefleksi::firstOrFail();
        $media = MediaPembelajaran::firstOrFail();

        $this->actingAs($murid)->post(route('murid.submit', $sesi), [
            'media_utama_id' => $media->id,
            'dimensi_interaksi' => 'antarmuka_ui',
            'teks' => 'Materinya cukup menarik tetapi tampilan aplikasinya kurang nyaman di layar ponsel saya.',
            'skala_paham' => 3,
            'skala_nyaman' => 2,
        ])->assertRedirect(route('murid.dashboard'));

        $page = $this->actingAs($murid)->get(route('murid.dashboard', ['tab' => 'riwayat']));
        $page->assertStatus(200);
        $page->assertDontSee('IndoBERT');
        $page->assertDontSee('Head 1');
        $page->assertDontSee('MTL-XAI');
        $page->assertDontSee('Luar biasa!');
    }

    public function test_guru_can_flag_reflection_for_admin_review_queue(): void
    {
        $guru = User::where('email', 'guru@emolearn.id')->firstOrFail();
        $refleksi = Refleksi::with('prediksi')->firstOrFail();
        $refleksi->prediksi->update(['needs_review' => false]);

        $this->actingAs($guru)
            ->post(route('guru.refleksi.flag', $refleksi))
            ->assertRedirect();

        $this->assertTrue($refleksi->prediksi->fresh()->needs_review);
    }

    public function test_demo_login_route_is_removed_and_inactive_users_cannot_login(): void
    {
        // Route demo tanpa password tidak boleh ada lagi di produksi
        $this->post('/login/demo', ['email' => 'admin@emolearn.id'])
            ->assertStatus(404);

        // Akun nonaktif ditolak walau password benar
        $guru = User::where('email', 'guru@emolearn.id')->firstOrFail();
        $guru->update(['is_active' => false]);

        $this->post(route('login.post'), [
            'email' => 'guru@emolearn.id',
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guru_cannot_access_another_gurus_session_and_admin_can_create_user(): void
    {
        $otherGuru = User::create([
            'name' => 'Guru Lain',
            'email' => 'guru2@emolearn.id',
            'password' => bcrypt('SecretPass123'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $sesi = SesiRefleksi::firstOrFail();
        $this->actingAs($otherGuru)
            ->get(route('guru.sesi.show', $sesi))
            ->assertStatus(403);

        $admin = User::where('email', 'admin@emolearn.id')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Siswa Baru',
                'email' => 'siswa.baru@emolearn.id',
                'password' => 'PasswordKuat2026',
                'role' => 'murid',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'siswa.baru@emolearn.id',
            'role' => 'murid',
        ]);
    }

    public function test_google_forms_import_handles_real_questionnaire_multi_emotion_format(): void
    {
        $guru = User::where('email', 'guru@emolearn.id')->firstOrFail();
        $sesi = SesiRefleksi::firstOrFail();

        $csvContent = "Timestamp,Nama Lengkap,Kelas,Jenis Interaksi Media Pembelajaran,Bagaimana perasaanmu saat menggunakan media pembelajaran digital tersebut,\"Ceritakan cara rinci pengalamanmu: Bagian atau fitur mana\",Nam Sekolah\n"
            . "2026-11-01,Reihan Maulana,9D,Scratch,\"Senang/suka, Antusias/Bersemangat, Frustasi\",\"Fitur yang disukai bisa eksperimen coding tetapi tata letak instruksi membingungkan dan bikin frustrasi\",SMPN 1 Semarang\n";

        $this->actingAs($guru)->post(route('guru.import.process'), [
            'sesi_id' => $sesi->id,
            'file_name' => 'kuesioner_nyata.csv',
            'raw_csv_base64' => base64_encode($csvContent),
            'map_teks' => 'Ceritakan cara rinci pengalamanmu: Bagian atau fitur mana',
            'map_nama_atau_email' => 'Nama Lengkap',
            'map_media' => 'Jenis Interaksi Media Pembelajaran',
            'map_emosi_mandiri' => 'Bagaimana perasaanmu saat menggunakan media pembelajaran digital tersebut',
        ])->assertRedirect(route('guru.sesi.show', $sesi));

        $this->assertDatabaseHas('refleksi', [
            'sesi_id' => $sesi->id,
            'nama_responden_impor' => 'Reihan Maulana',
            'emosi_mandiri' => 'Frustrasi',
            'sentimen_mandiri' => 'Negatif',
        ]);
    }
}

