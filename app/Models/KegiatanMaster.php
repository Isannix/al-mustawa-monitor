<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KegiatanMaster extends Model
{
    protected $table = 'kegiatan_master';

    protected $fillable = [
        'nama',
        'kategori',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
