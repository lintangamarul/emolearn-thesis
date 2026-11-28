<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prediksi extends Model
{
    protected $table = 'prediksi';

    protected $fillable = [
        'refleksi_id',
        'model_versi_id',
        'label_emosi',
        'confidence_emosi',
        'probabilitas_emosi',
        'label_sentimen',
        'confidence_sentimen',
        'probabilitas_sentimen',
        'is_consistent',
        'frasa_pemicu',
        'xai_token_attributions',
        'xai_summary',
        'xai_method',
        'status',
        'needs_review',
        'predicted_at',
    ];

    protected function casts(): array
    {
        return [
            'confidence_emosi' => 'float',
            'probabilitas_emosi' => 'array',
            'confidence_sentimen' => 'float',
            'probabilitas_sentimen' => 'array',
            'is_consistent' => 'boolean',
            'frasa_pemicu' => 'array',
            'xai_token_attributions' => 'array',
            'needs_review' => 'boolean',
            'predicted_at' => 'datetime',
        ];
    }

    public function refleksi(): BelongsTo
    {
        return $this->belongsTo(Refleksi::class, 'refleksi_id');
    }

    public function modelVersi(): BelongsTo
    {
        return $this->belongsTo(ModelVersi::class, 'model_versi_id');
    }
}

