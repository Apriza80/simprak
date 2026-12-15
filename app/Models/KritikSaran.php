<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KritikSaran extends Model
{
    use HasFactory;

    protected $fillable = [
        'mahasiswa_id',
        'is_anonim',
        'kategori',
        'nama_lab',
        'praktikum_id',
        'topik_lainnya',
        'rating',
        'pesan',
        'foto_bukti',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'is_anonim' => 'boolean',
            'rating' => 'integer',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function praktikum(): BelongsTo
    {
        return $this->belongsTo(Praktikum::class);
    }
}