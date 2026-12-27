<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanIzin extends Model
{
    protected $table = 'pengajuan_izin';

    protected $fillable = [
        'siswa_id',
        'wali_user_id',
        'tanggal',
        'jenis',
        'alasan',
        'status',
        'applied_by',
        'applied_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'applied_at' => 'datetime',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function wali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'wali_user_id');
    }

    public function penerap(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applied_by');
    }
}
