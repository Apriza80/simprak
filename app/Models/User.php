<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'nim_nip',
        'name',
        'email',
        'no_hp',
        'role',
        'foto_profil',
        'is_password_changed',
        'is_active',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_password_changed' => 'boolean',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function kelompokAslab(): HasMany
    {
        return $this->hasMany(Kelompok::class, 'aslab_id');
    }

    public function kelompoks(): BelongsToMany
    {
        return $this->belongsToMany(Kelompok::class, 'kelompok_anggota', 'mahasiswa_id', 'kelompok_id')
            ->withTimestamps();
    }

    public function pengumpulanLaporans(): HasMany
    {
        return $this->hasMany(PengumpulanLaporan::class, 'mahasiswa_id');
    }

    public function laporanKomentars(): HasMany
    {
        return $this->hasMany(LaporanKomentar::class, 'aslab_id');
    }

    public function pindahKelompoks(): HasMany
    {
        return $this->hasMany(PindahKelompok::class, 'mahasiswa_id');
    }

    public function kritikSarans(): HasMany
    {
        return $this->hasMany(KritikSaran::class, 'mahasiswa_id');
    }
}