<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rekomendasi extends Model
{
    protected $table = 'rekomendasi';

    protected $fillable = [
        'sesi_id',
        'media_id',
        'dimensi_interaksi',
        'tipe',
        'tujuan',
        'severity',
        'pesan',
        'bukti_xai',
        'dasar',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'bukti_xai' => 'array',
            'dasar' => 'array',
        ];
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiRefleksi::class, 'sesi_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaPembelajaran::class, 'media_id');
    }
}

