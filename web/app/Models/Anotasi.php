<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Anotasi extends Model
{
    protected $table = 'anotasi';

    protected $fillable = [
        'refleksi_id',
        'annotator_id',
        'label_emosi',
        'label_sentimen',
        'frasa_rasional',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'frasa_rasional' => 'array',
        ];
    }

    public function refleksi(): BelongsTo
    {
        return $this->belongsTo(Refleksi::class, 'refleksi_id');
    }

    public function annotator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'annotator_id');
    }
}

