<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaPembelajaran extends Model
{
    protected $table = 'media_pembelajaran';

    protected $fillable = ['nama', 'jenis', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}

