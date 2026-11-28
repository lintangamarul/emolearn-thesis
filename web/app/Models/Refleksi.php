<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Refleksi extends Model
{
    protected $table = 'refleksi';

    public const DIMENSI_LABELS = [
        'konten_materi' => 'Isi & Penjelasan Materi (Learner–Content)',
        'antarmuka_ui' => 'Tampilan & Menu Antarmuka (Learner–Interface)',
        'sistem_teknis' => 'Kondisi Teknis Aplikasi/Jaringan (Learner–System)',
        'metode_interaksi' => 'Cara Kegiatan/Tugas/Diskusi (Learner–Activity)',
        'tidak_spesifik' => 'Tidak Ada yang Spesifik',
    ];

    public const EMOTION_TO_SENTIMENT = [
        'Senang' => 'Positif',
        'Antusias' => 'Positif',
        'Netral' => 'Netral',
        'Bingung' => 'Negatif',
        'Bosan' => 'Negatif',
        'Frustrasi' => 'Negatif',
    ];

    protected $fillable = [
        'sesi_id',
        'murid_id',
        'nama_responden_impor',
        'media_utama_id',
        'media_tambahan',
        'teks',
        'teks_tambahan',
        'dimensi_interaksi',
        'skala_paham',
        'skala_nyaman',
        'emosi_mandiri',
        'sentimen_mandiri',
        'consent_penelitian',
        'sumber',
        'impor_batch_id',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'media_tambahan' => 'array',
            'consent_penelitian' => 'boolean',
            'submitted_at' => 'datetime',
        ];
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiRefleksi::class, 'sesi_id');
    }

    public function murid(): BelongsTo
    {
        return $this->belongsTo(User::class, 'murid_id');
    }

    public function mediaUtama(): BelongsTo
    {
        return $this->belongsTo(MediaPembelajaran::class, 'media_utama_id');
    }

    public function prediksi(): HasOne
    {
        return $this->hasOne(Prediksi::class, 'refleksi_id');
    }

    public function anotasi(): HasMany
    {
        return $this->hasMany(Anotasi::class, 'refleksi_id');
    }

    public function getNamaSiswaAttribute(): string
    {
        return $this->murid?->name ?? $this->nama_responden_impor ?? 'Siswa Anonim';
    }
}

