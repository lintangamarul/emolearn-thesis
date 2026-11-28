<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'nis_nip',
        'kelas_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function sesiRefleksi(): HasMany
    {
        return $this->hasMany(SesiRefleksi::class, 'guru_id');
    }

    public function refleksi(): HasMany
    {
        return $this->hasMany(Refleksi::class, 'murid_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isGuru(): bool
    {
        return $this->role === 'guru';
    }

    public function isMurid(): bool
    {
        return $this->role === 'murid';
    }

    public function getCleanNameAttribute(): string
    {
        $name = trim((string) $this->name);
        $name = preg_replace('/\s*\((?:Guru|Siswa|Murid|Admin)[^)]*\)/i', '', $name) ?? $name;
        if ($this->role === 'admin' && preg_match('/^Admin\s+(.+)$/i', $name, $m)) {
            $name = 'Koordinator ' . trim($m[1]);
        }

        return trim($name) ?: $this->name;
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/u', trim($this->clean_name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (empty($parts)) {
            return 'U';
        }
        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2));
        }

        return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            'admin' => 'Admin & Peneliti',
            'guru' => 'Guru Pengampu',
            default => 'Siswa SMP',
        };
    }
}
