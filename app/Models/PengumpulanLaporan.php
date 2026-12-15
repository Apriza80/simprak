<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengumpulanLaporan extends Model
{
    use HasFactory;

    protected $fillable = [
        'sesi_praktikum_id',
        'kelompok_id',
        'mahasiswa_id',
        'tahap',
        'versi_revisi',
        'nama_file',
        'path_file',
        'uploaded_at',
        'seen_by_aslab_at',
        'is_upload_unlocked',
    ];

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
            'seen_by_aslab_at' => 'datetime',
            'is_upload_unlocked' => 'boolean',
        ];
    }

    public function sesiPraktikum(): BelongsTo
    {
        return $this->belongsTo(SesiPraktikum::class);
    }

    public function kelompok(): BelongsTo
    {
        return $this->belongsTo(Kelompok::class);
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function komentars(): HasMany
    {
        return $this->hasMany(LaporanKomentar::class)->latest();
    }

    public function tandaiSudahDilihatAslab(): void
    {
        if (is_null($this->seen_by_aslab_at)) {
            $this->update(['seen_by_aslab_at' => now()]);
        }
    }
}