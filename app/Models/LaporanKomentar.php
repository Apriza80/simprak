<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanKomentar extends Model
{
    use HasFactory;

    protected $fillable = [
        'pengumpulan_laporan_id',
        'aslab_id',
        'bagian_dokumen',
        'isi_komentar',
    ];

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(PengumpulanLaporan::class, 'pengumpulan_laporan_id');
    }

    public function aslab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aslab_id');
    }
}