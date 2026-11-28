<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = ['nama', 'tahun_ajaran'];

    public function murid(): HasMany
    {
        return $this->hasMany(User::class, 'kelas_id')->where('role', 'murid');
    }

    public function sesiRefleksi(): HasMany
    {
        return $this->hasMany(SesiRefleksi::class, 'kelas_id');
    }
}

