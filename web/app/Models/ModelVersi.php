<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModelVersi extends Model
{
    protected $table = 'model_versi';

    protected $fillable = [
        'nama',
        'arsitektur',
        'metrik',
        'artefak_path',
        'is_active',
        'trained_at',
    ];

    protected function casts(): array
    {
        return [
            'metrik' => 'array',
            'is_active' => 'boolean',
            'trained_at' => 'datetime',
        ];
    }
}

