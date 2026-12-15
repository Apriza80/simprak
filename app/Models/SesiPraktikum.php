<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesiPraktikum extends Model
{
    use HasFactory;

    protected $fillable = [
        'praktikum_id',
        'nomor_sesi',
        'judul_sesi',
        'file_modul',
        'acc_deadline',
        'revisi_deadline',
        'final_deadline',
        'is_open',
    ];

    protected function casts(): array
    {
        return [
            'acc_deadline' => 'datetime',
            'revisi_deadline' => 'datetime',
            'final_deadline' => 'datetime',
            'is_open' => 'boolean',
        ];
    }

    public function praktikum(): BelongsTo
    {
        return $this->belongsTo(Praktikum::class);
    }

    public function pengumpulanLaporans(): HasMany
    {
        return $this->hasMany(PengumpulanLaporan::class);
    }

    public function deadlineTahap(string $tahap)
    {
        return match ($tahap) {
            'acc' => $this->acc_deadline,
            'revisi' => $this->revisi_deadline,
            'final' => $this->final_deadline,
            default => null,
        };
    }

    public function isTahapTerkunci(string $tahap, bool $unlockedByAslab = false): bool
    {
        if (!$this->is_open) {
            return true;
        }

        if ($unlockedByAslab) {
            return false;
        }

        $deadline = $this->deadlineTahap($tahap);
        return $deadline ? now()->greaterThan($deadline) : false;
    }
}