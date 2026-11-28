<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImporBatch extends Model
{
    protected $table = 'impor_batch';

    protected $fillable = [
        'pengunggah_id',
        'sesi_id',
        'nama_file',
        'hash_file',
        'pemetaan_kolom',
        'status',
        'total_baris',
        'baris_valid',
        'baris_galat',
        'laporan_galat',
    ];

    protected function casts(): array
    {
        return [
            'pemetaan_kolom' => 'array',
            'laporan_galat' => 'array',
        ];
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengunggah_id');
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiRefleksi::class, 'sesi_id');
    }
}

