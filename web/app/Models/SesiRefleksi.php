<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesiRefleksi extends Model
{
    protected $table = 'sesi_refleksi';

    protected $fillable = [
        'guru_id',
        'kelas_id',
        'mapel_id',
        'topik',
        'judul',
        'dibuka_pada',
        'ditutup_pada',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'dibuka_pada' => 'datetime',
            'ditutup_pada' => 'datetime',
        ];
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mapel_id');
    }

    public function opsiMedia(): BelongsToMany
    {
        return $this->belongsToMany(
            MediaPembelajaran::class,
            'sesi_media_opsi',
            'sesi_id',
            'media_id'
        );
    }

    public function refleksi(): HasMany
    {
        return $this->hasMany(Refleksi::class, 'sesi_id');
    }

    public function rekomendasi(): HasMany
    {
        return $this->hasMany(Rekomendasi::class, 'sesi_id');
    }
}

