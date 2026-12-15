<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelompok extends Model
{
    use HasFactory;

    protected $fillable = [
        'praktikum_id',
        'nama_kelompok',
        'jadwal',
        'dosen_pengampu',
        'aslab_id',
    ];

    public function praktikum(): BelongsTo
    {
        return $this->belongsTo(Praktikum::class);
    }

    public function aslab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aslab_id');
    }

    public function anggota(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'kelompok_anggota', 'kelompok_id', 'mahasiswa_id')
            ->withTimestamps();
    }

    public function pengumpulanLaporans(): HasMany
    {
        return $this->hasMany(PengumpulanLaporan::class);
    }
}