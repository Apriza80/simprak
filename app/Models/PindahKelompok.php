<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PindahKelompok extends Model
{
    use HasFactory;

    protected $fillable = [
        'mahasiswa_id',
        'praktikum_id',
        'kelompok_asal_id',
        'kelompok_tujuan_id',
        'alasan',
        'status',
        'catatan_laboran',
    ];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function praktikum(): BelongsTo
    {
        return $this->belongsTo(Praktikum::class);
    }

    public function kelompokAsal(): BelongsTo
    {
        return $this->belongsTo(Kelompok::class, 'kelompok_asal_id');
    }

    public function kelompokTujuan(): BelongsTo
    {
        return $this->belongsTo(Kelompok::class, 'kelompok_tujuan_id');
    }
}