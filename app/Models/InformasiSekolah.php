<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InformasiSekolah extends Model
{
    protected $table = 'informasi_sekolah';

    protected $fillable = [
        'jenis',
        'judul',
        'tanggal_mulai',
        'tanggal_selesai',
        'isi',
        'auto_publish',
        'publish_at',
        'expire_at',
        'manual_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'auto_publish' => 'boolean',
            'manual_active' => 'boolean',
            'publish_at' => 'date',
            'expire_at' => 'date',
        ];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
