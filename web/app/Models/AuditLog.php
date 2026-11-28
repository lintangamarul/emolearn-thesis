<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $table = 'audit_log';

    protected $fillable = ['user_id', 'aksi', 'target', 'meta'];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function record(?int $userId, string $aksi, ?string $target = null, array $meta = []): void
    {
        static::create([
            'user_id' => $userId,
            'aksi' => $aksi,
            'target' => $target,
            'meta' => $meta,
        ]);
    }
}

