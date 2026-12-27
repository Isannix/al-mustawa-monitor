<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatatanKegiatan extends Model
{
    protected $table = 'catatan_kegiatan';

    protected $fillable = [
        'siswa_id',
        'kelas_id',
        'jadwal_id',
        'ekskul_id',
        'tanggal',
        'nama_kegiatan',
        'kategori',
        'rentang_jam',
        'status',
        'catatan',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class, 'jadwal_id');
    }

    public function ekskul(): BelongsTo
    {
        return $this->belongsTo(Ekstrakurikuler::class, 'ekskul_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
