<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mata_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('kode', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('media_pembelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('jenis', 50)->default('lms'); // video, kuis, lms, dokumen, simulasi, diskusi, lainnya
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('guru_pengampu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('mapel_id')->constrained('mata_pelajaran')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['guru_id', 'kelas_id', 'mapel_id']);
        });

        Schema::create('sesi_refleksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('mapel_id')->constrained('mata_pelajaran')->cascadeOnDelete();
            $table->string('topik', 150)->nullable();
            $table->string('judul', 180);
            $table->timestamp('dibuka_pada')->nullable();
            $table->timestamp('ditutup_pada')->nullable();
            $table->string('status', 20)->default('dibuka')->index(); // dibuka, ditutup
            $table->timestamps();
        });

        Schema::create('sesi_media_opsi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_id')->constrained('sesi_refleksi')->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media_pembelajaran')->cascadeOnDelete();
            $table->unique(['sesi_id', 'media_id']);
        });

        Schema::create('impor_batch', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengunggah_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('sesi_id')->constrained('sesi_refleksi')->cascadeOnDelete();
            $table->string('nama_file');
            $table->string('hash_file', 64)->nullable();
            $table->jsonb('pemetaan_kolom')->nullable();
            $table->string('status', 30)->default('selesai');
            $table->unsignedInteger('total_baris')->default(0);
            $table->unsignedInteger('baris_valid')->default(0);
            $table->unsignedInteger('baris_galat')->default(0);
            $table->jsonb('laporan_galat')->nullable();
            $table->timestamps();
        });

        Schema::create('refleksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_id')->constrained('sesi_refleksi')->cascadeOnDelete();
            $table->foreignId('murid_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_responden_impor', 120)->nullable();
            $table->foreignId('media_utama_id')->nullable()->constrained('media_pembelajaran')->nullOnDelete();
            $table->jsonb('media_tambahan')->nullable();
            $table->text('teks');
            $table->text('teks_tambahan')->nullable();
            // 4 Dimensi Interaksi Pembelajaran Digital: konten_materi, antarmuka_ui, sistem_teknis, metode_interaksi, tidak_spesifik
            $table->string('dimensi_interaksi', 40)->default('konten_materi')->index();
            $table->unsignedTinyInteger('skala_paham')->default(3);
            $table->unsignedTinyInteger('skala_nyaman')->default(3);
            $table->string('emosi_mandiri', 30)->nullable();
            $table->string('sentimen_mandiri', 20)->nullable();
            $table->boolean('consent_penelitian')->default(true);
            $table->string('sumber', 30)->default('app'); // app, google_forms, elisitasi
            $table->foreignId('impor_batch_id')->nullable()->constrained('impor_batch')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['sesi_id', 'media_utama_id']);
            $table->index(['sesi_id', 'dimensi_interaksi']);
        });

        Schema::create('model_versi', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80)->unique();
            $table->string('arsitektur', 120)->default('Multitask IndoBERT-CNN + Dual-Level XAI');
            $table->jsonb('metrik')->nullable();
            $table->string('artefak_path')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamp('trained_at')->nullable();
            $table->timestamps();
        });

        Schema::create('prediksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('refleksi_id')->unique()->constrained('refleksi')->cascadeOnDelete();
            $table->foreignId('model_versi_id')->nullable()->constrained('model_versi')->nullOnDelete();
            $table->string('label_emosi', 30)->index(); // Senang, Antusias, Netral, Bingung, Bosan, Frustrasi
            $table->decimal('confidence_emosi', 6, 4)->default(0);
            $table->jsonb('probabilitas_emosi')->nullable();
            $table->string('label_sentimen', 20)->index(); // Positif, Netral, Negatif
            $table->decimal('confidence_sentimen', 6, 4)->default(0);
            $table->jsonb('probabilitas_sentimen')->nullable();
            $table->boolean('is_consistent')->default(true)->index();
            $table->jsonb('frasa_pemicu')->nullable(); // Trigger N-Grams dari CNN (Emosi & Sentimen)
            $table->jsonb('xai_token_attributions')->nullable(); // Skor per kata dari Integrated Gradients / LIME
            $table->text('xai_summary')->nullable();
            $table->string('xai_method', 50)->default('cnn_ngram+integrated_gradients');
            $table->string('status', 20)->default('done'); // pending, done, failed
            $table->boolean('needs_review')->default(false)->index();
            $table->timestamp('predicted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('anotasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('refleksi_id')->constrained('refleksi')->cascadeOnDelete();
            $table->foreignId('annotator_id')->constrained('users')->cascadeOnDelete();
            $table->string('label_emosi', 30);
            $table->string('label_sentimen', 20);
            $table->jsonb('frasa_rasional')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('rekomendasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_id')->constrained('sesi_refleksi')->cascadeOnDelete();
            $table->foreignId('media_id')->nullable()->constrained('media_pembelajaran')->nullOnDelete();
            $table->string('dimensi_interaksi', 40)->nullable();
            $table->string('tipe', 60);
            $table->string('tujuan', 40)->default('guru'); // guru, pengembang, admin
            $table->string('severity', 20)->default('sedang'); // tinggi, sedang, info
            $table->text('pesan');
            $table->jsonb('bukti_xai')->nullable(); // Frasa pemicu XAI & contoh kutipan
            $table->jsonb('dasar')->nullable();
            $table->string('status', 30)->default('baru'); // baru, dibaca, ditindaklanjuti
            $table->timestamps();
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->string('key', 80)->primary();
            $table->string('value', 255);
            $table->timestamps();
        });

        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 100);
            $table->string('target', 120)->nullable();
            $table->jsonb('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('rekomendasi');
        Schema::dropIfExists('anotasi');
        Schema::dropIfExists('prediksi');
        Schema::dropIfExists('model_versi');
        Schema::dropIfExists('refleksi');
        Schema::dropIfExists('impor_batch');
        Schema::dropIfExists('sesi_media_opsi');
        Schema::dropIfExists('sesi_refleksi');
        Schema::dropIfExists('guru_pengampu');
        Schema::dropIfExists('media_pembelajaran');
        Schema::dropIfExists('mata_pelajaran');
    }
};

