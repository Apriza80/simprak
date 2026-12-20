<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanKomentar extends Model
{
    use HasFactory;

    protected $table = 'laporan_komentars';

    protected $fillable = [
        'pengumpulan_laporan_id',
        'aslab_id',
        'tahap',
        'halaman',
        'bagian_dokumen',
        'kutipan',
        'isi_komentar',
        'pos_x',
        'pos_y',
        'pos_w',
        'pos_h',
        'is_resolved',
    ];

    protected function casts(): array
    {
        return [
            'halaman' => 'integer',
            'pos_x' => 'float',
            'pos_y' => 'float',
            'pos_w' => 'float',
            'pos_h' => 'float',
            'is_resolved' => 'boolean',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(PengumpulanLaporan::class, 'pengumpulan_laporan_id');
    }

    public function aslab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aslab_id');
    }
}