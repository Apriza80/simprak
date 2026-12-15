<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Praktikum extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_praktikum',
        'nama_lab',
        'tahun_ajaran',
        'is_pindah_kelompok_open',
    ];

    protected function casts(): array
    {
        return [
            'is_pindah_kelompok_open' => 'boolean',
        ];
    }

    public function sesiPraktikums(): HasMany
    {
        return $this->hasMany(SesiPraktikum::class)->orderBy('nomor_sesi');
    }

    public function kelompoks(): HasMany
    {
        return $this->hasMany(Kelompok::class);
    }

    public function pindahKelompoks(): HasMany
    {
        return $this->hasMany(PindahKelompok::class);
    }

    public function kritikSarans(): HasMany
    {
        return $this->hasMany(KritikSaran::class);
    }
}